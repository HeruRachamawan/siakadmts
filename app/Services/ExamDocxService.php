<?php

namespace App\Services;

use App\Models\ExamPackage;
use App\Models\ExamQuestion;
use App\Models\SchoolSetting;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

class ExamDocxService
{
    private const MAX_DOCX_UNCOMPRESSED_BYTES = 26214400; // 25 MB zip-bomb guard
    private const ALLOWED_IMAGE_EXTS = ['png', 'jpg', 'jpeg', 'gif', 'webp'];

    private const SECTION_TITLES = [
        'pg' => ['roman' => 'I', 'label' => 'PILIHAN GANDA', 'tag' => '[PG]', 'desc' => 'Pilihlah satu jawaban yang paling tepat!'],
        'pg_complex' => ['roman' => 'II', 'label' => 'PILIHAN GANDA KOMPLEKS', 'tag' => '[PGK]', 'desc' => 'Pilih lebih dari satu jawaban yang benar!'],
        'true_false' => ['roman' => 'III', 'label' => 'BENAR / SALAH', 'tag' => '[BENAR_SALAH]', 'desc' => 'Tentukan Benar (B) atau Salah (S)!'],
        'matching' => ['roman' => 'IV', 'label' => 'MENJODOHKAN', 'tag' => '[MENJODOHKAN]', 'desc' => 'Pasangkan pernyataan dengan jawaban yang sesuai!'],
        'short_answer' => ['roman' => 'V', 'label' => 'ISIAN SINGKAT', 'tag' => '[ISIAN]', 'desc' => 'Isilah titik-titik dengan jawaban yang singkat dan tepat!'],
        'essay' => ['roman' => 'VI', 'label' => 'URAIAN / ESSAY', 'tag' => '[ESSAY]', 'desc' => 'Jawablah pertanyaan berikut dengan jelas dan lengkap!'],
    ];

    private const DEFAULT_WEIGHTS = [
        'pg' => 1.00,
        'pg_complex' => 3.00,
        'true_false' => 2.00,
        'matching' => 3.00,
        'short_answer' => 2.00,
        'essay' => 5.00,
    ];

    private const ARABIC_OPTION_MAP = [
        'أ' => 'A',
        'ا' => 'A',
        'إ' => 'A',
        'آ' => 'A',
        'ب' => 'B',
        'ج' => 'C',
        'ت' => 'C',
        'د' => 'D',
        'ث' => 'D',
        'هـ' => 'E',
        'ه' => 'E',
    ];

    private const OPTION_MARKER_REGEX = '(?:[A-Ea-e]|أ|ا|إ|آ|ب|ج|ت|د|ث|هـ|ه)';

    private const SUPERSCRIPT_MAP = [
        '0' => '⁰', '1' => '¹', '2' => '²', '3' => '³', '4' => '⁴',
        '5' => '⁵', '6' => '⁶', '7' => '⁷', '8' => '⁸', '9' => '⁹',
        '+' => '⁺', '-' => '⁻', '=' => '⁼', '(' => '⁽', ')' => '⁾',
        'n' => 'ⁿ', 'i' => 'ⁱ', 'o' => 'ᵒ',
    ];

    private const SUBSCRIPT_MAP = [
        '0' => '₀', '1' => '₁', '2' => '₂', '3' => '₃', '4' => '₄',
        '5' => '₅', '6' => '₆', '7' => '₇', '8' => '₈', '9' => '₉',
        '+' => '₊', '-' => '₋', '=' => '₌', '(' => '₍', ')' => '₎',
    ];

    /**
     * Generate a .docx binary file path (temp file) either as blank Template Naskah Soal
     * or exported from an existing ExamPackage.
     */
    public function createDocxFile(?ExamPackage $package = null, bool $isTemplate = false): string
    {
        $mediaFiles = []; // [['relId' => 'rId100', 'zipPath' => 'word/media/img_1.png', 'srcPath' => '...', 'ext' => 'png', 'widthEmu' => ..., 'heightEmu' => ...]]
        $nextRelNum = 100;

        $bodyXml = '';

        if ($isTemplate || !$package) {
            $bodyXml .= $this->buildHeaderBannerXml(
                'TEMPLATE NASKAH SOAL & KISI-KISI (.DOCX)',
                'MTs AL-HASANAH — FORMAT SIAP IMPORT KE BANK SOAL'
            );
            $bodyXml .= $this->buildInstructionBoxXml([
                'PETUNJUK PENGISIAN TEMPLATE:',
                '1. Tulis soal di bawah penanda bagian tipe soal ([PG], [PGK], [BENAR_SALAH], [MENJODOHKAN], [ISIAN], atau [ESSAY]).',
                '2. Nomor soal ditulis berurutan dengan format "1. Teks soal..." lalu pilihan "A. ...", "B. ...", "C. ...", "D. ...".',
                '3. Baris [Kunci: ...], [Materi: ...], [Indikator: ...], dan [Level: L1 | Kesukaran: mudah | Bobot: 1] bersifat opsional (jika belum diisi, tetap bisa diimpor lalu dilengkapi di aplikasi).',
                '4. Mendukung tulisan Arab (UTF-8), cetak tebal/miring/garis bawah, pangkat/indeks, serta gambar yang ditempel langsung pada soal.',
            ]);

            $bodyXml .= $this->buildSampleTemplateBodyXml();
        } else {
            $school = SchoolSetting::getSetting();
            $schoolName = strtoupper($school->school_name ?? 'MTs AL-HASANAH');
            $subjectName = $package->subject?->name ?? 'Mata Pelajaran';
            $classLabel = $package->target_grade
                ? ('Kelas ' . $package->target_grade . ' (Global)')
                : ('Kelas ' . ($package->classRoom?->name ?? '-'));
            $examTypeLabel = strtoupper($package->exam_type ?? 'UJIAN');
            $semLabel = ucfirst($package->semester ?? 'Ganjil');

            $bodyXml .= $this->buildHeaderBannerXml(
                "{$examTypeLabel} — {$package->title}",
                "{$schoolName} | {$subjectName} | {$classLabel} | Semester {$semLabel}"
            );

            $grouped = $package->questions()
                ->orderBy('question_number')
                ->get()
                ->groupBy(fn($q) => $q->question_type ?: 'pg');

            $subjectLower = strtolower(trim((string) ($package->subject?->name ?? '')));
            $subjCodeCheck = strtoupper(trim((string) preg_replace('/\d+/', '', (string) ($package->subject?->code ?? ''))));
            $isArabicSubject = str_contains($subjectLower, 'bahasa arab') || str_contains($subjectLower, 'arab') || $subjCodeCheck === 'BA';

            foreach (self::SECTION_TITLES as $typeKey => $meta) {
                $qs = $grouped->get($typeKey);
                if (!$qs || $qs->isEmpty()) {
                    continue;
                }

                $bodyXml .= $this->buildSectionBlockXml($typeKey, $qs, $meta, $mediaFiles, $nextRelNum, $isArabicSubject);
            }
        }

        $bodyXml .= '<w:sectPr><w:pgSz w:w="12240" w:h="15840"/><w:pgMar w:top="1080" w:right="1080" w:bottom="1080" w:left="1080"/></w:sectPr>';

        $documentXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" '
            . 'xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing" '
            . 'xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" '
            . 'xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture">'
            . '<w:body>' . $bodyXml . '</w:body>'
            . '</w:document>';

        $tmpPath = tempnam(sys_get_temp_dir(), 'exam_docx_');
        if ($tmpPath === false) {
            throw new \RuntimeException('Gagal membuat file sementara untuk export .docx.');
        }

        $zip = new ZipArchive();
        if ($zip->open($tmpPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Gagal menginisialisasi arsip .docx.');
        }

        $zip->addFromString('[Content_Types].xml', $this->buildContentTypesXml($mediaFiles));
        $zip->addFromString('_rels/.rels', $this->buildRootRelsXml());
        $zip->addFromString('word/_rels/document.xml.rels', $this->buildDocumentRelsXml($mediaFiles));
        $zip->addFromString('word/styles.xml', $this->buildStylesXml());
        $zip->addFromString('word/document.xml', $documentXml);

        foreach ($mediaFiles as $m) {
            if (is_file($m['srcPath'])) {
                $zip->addFile($m['srcPath'], $m['zipPath']);
            }
        }

        $zip->close();

        return $tmpPath;
    }

    /**
     * Parse a .docx file into structured ExamQuestion items ready for preview & batch commit.
     */
    public function parseDocx(string $filePath): array
    {
        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new \InvalidArgumentException('File .docx tidak valid atau rusak.');
        }

        $docXml = $zip->getFromName('word/document.xml');
        if ($docXml === false) {
            $zip->close();
            throw new \InvalidArgumentException('Struktur word/document.xml tidak ditemukan di dalam file .docx.');
        }

        // Zip bomb & XML size check
        $totalUncompressed = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            $totalUncompressed += ($stat['size'] ?? 0);
            if ($totalUncompressed > self::MAX_DOCX_UNCOMPRESSED_BYTES) {
                $zip->close();
                throw new \InvalidArgumentException('Ukuran konten .docx melebihi batas aman 25 MB.');
            }
        }

        $relsMap = $this->parseRelsMap($zip);
        $numberingDefs = $this->parseNumberingDefs($zip);
        $extractedImagesCache = [];

        $dom = new \DOMDocument();
        $prevUseErrors = libxml_use_internal_errors(true);
        $loaded = $dom->loadXML($docXml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($prevUseErrors);

        if (!$loaded) {
            $zip->close();
            throw new \InvalidArgumentException('Gagal membaca XML isi dokumen .docx.');
        }

        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
        $xpath->registerNamespace('r', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships');
        $xpath->registerNamespace('a', 'http://schemas.openxmlformats.org/drawingml/2006/main');
        $xpath->registerNamespace('m', 'http://schemas.openxmlformats.org/officeDocument/2006/math');

        $numCounters = []; // [numId => [ilvl => currentCount]]
        $blocks = [];

        // Extract top-level body nodes in order (including blocks wrapped inside Word <w:sdt> content controls)
        $bodyChildren = $xpath->query('/w:document/w:body/*');
        $this->appendDocxNodesToBlocks($xpath, $bodyChildren, $zip, $relsMap, $numberingDefs, $numCounters, $extractedImagesCache, $blocks);

        $zip->close();

        return $this->parseParagraphBlocks($blocks);
    }

    private function appendDocxNodesToBlocks(
        \DOMXPath $xpath,
        ?\DOMNodeList $nodes,
        ZipArchive $zip,
        array $relsMap,
        array $numberingDefs,
        array &$numCounters,
        array &$extractedImagesCache,
        array &$blocks
    ): void {
        if (!$nodes) {
            return;
        }
        foreach ($nodes as $node) {
            if ($node->nodeName === 'w:p') {
                $blocks[] = $this->extractSingleParagraphBlock($xpath, $node, $zip, $relsMap, $numberingDefs, $numCounters, $extractedImagesCache);
            } elseif ($node->nodeName === 'w:tbl') {
                $tableBlocks = $this->extractTableBlocks($xpath, $node, $zip, $relsMap, $numberingDefs, $numCounters, $extractedImagesCache);
                foreach ($tableBlocks as $tb) {
                    $blocks[] = $tb;
                }
            } elseif ($node->nodeName === 'w:sdt') {
                $sdtChildren = $xpath->query('./w:sdtContent/*', $node);
                $this->appendDocxNodesToBlocks($xpath, $sdtChildren, $zip, $relsMap, $numberingDefs, $numCounters, $extractedImagesCache, $blocks);
            }
        }
    }

    /**
     * Parse raw pasted multi-question text (e.g. copied from Google Docs or Microsoft Word)
     * into structured ExamQuestion items.
     */
    public function parsePlainText(string $rawText): array
    {
        $normalized = str_replace(["\r\n", "\r"], "\n", $rawText);
        $lines = explode("\n", $normalized);
        $blocks = [];
        $pendingPipeRows = [];
        $pendingTabRows = [];

        $flushBufferedTable = function (array &$rows, string $fallbackJoin) use (&$blocks) {
            if (empty($rows)) {
                return;
            }
            // Word plain-text table copies often emit "<num>.\t\t<cell>" leaving cell[1] blank while header[1] is populated
            $headerCols = count($rows[0] ?? []);
            if ($headerCols >= 3 && count($rows) >= 2 && trim((string) ($rows[0][1]['text'] ?? '')) !== '') {
                for ($ri = 1; $ri < count($rows); $ri++) {
                    if (count($rows[$ri]) === $headerCols + 1
                        && preg_match('/^\d{1,3}[\.\)]?$/', trim((string) ($rows[$ri][0]['text'] ?? '')))
                        && trim((string) ($rows[$ri][1]['text'] ?? '')) === ''
                    ) {
                        array_splice($rows[$ri], 1, 1);
                    }
                }
            }
            $isSingleMatchingRow = count($rows) === 1
                && count($rows[0]) >= 2
                && preg_match('/^[A-Za-z][\.\)]\s+/', trim($rows[0][count($rows[0]) - 1]['text'] ?? ''));
            if (count($rows) >= 2 || $isSingleMatchingRow) {
                $blocks[] = [
                    'kind' => 'table_rows',
                    'rows' => $rows,
                    'from_plain_text' => true,
                ];
            } else {
                $singleImg = null;
                $singleNeedsImg = false;
                $singleImgPos = null;
                $firstTextCol = null;
                $firstImgCol = null;
                foreach ($rows[0] as $cIdx => $c) {
                    if ($firstTextCol === null && trim((string) ($c['text'] ?? '')) !== '') {
                        $firstTextCol = $cIdx;
                    }
                    if ($singleImg === null && !empty($c['image'])) {
                        $singleImg = $c['image'];
                        $singleImgPos = $c['image_position'] ?? null;
                        $firstImgCol = $cIdx;
                    } elseif ($firstImgCol === null && !empty($c['needs_image'])) {
                        $firstImgCol = $cIdx;
                    }
                    if (!empty($c['needs_image'])) {
                        $singleNeedsImg = true;
                    }
                }
                if (($singleImg || $singleNeedsImg) && $singleImgPos === null && $firstTextCol !== null && $firstImgCol !== null) {
                    $singleImgPos = $firstImgCol >= $firstTextCol ? 'right' : 'left';
                }
                $singleText = trim(implode($fallbackJoin, array_map(fn($c) => $c['text'], $rows[0])));
                $blocks[] = [
                    'kind' => 'paragraph',
                    'text' => $singleText,
                    'html' => $singleText !== '' ? e($singleText) : '',
                    'image' => $singleImg,
                    'image_position' => $singleImgPos,
                    'needs_image' => $singleNeedsImg,
                ];
            }
            $rows = [];
        };

        foreach ($lines as $line) {
            $noBidi = str_replace(["ا\u{0654}", "ا\u{0655}", "\u{06D4}"], ['أ', 'إ', '.'], $line);
            $noBidi = preg_replace('/[\x{00A0}\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}\x{FEFF}]/u', ' ', $noBidi);
            $clean = trim($noBidi);

            if (preg_match('/^\|(.+)\|$/u', $clean, $pm)) {
                $flushBufferedTable($pendingTabRows, ' ');
                // Skip Markdown divider rows like |---|---|
                if (preg_match('/^[\|\s:\-]+$/u', $clean)) {
                    continue;
                }
                $rawCells = explode('|', trim($clean, '|'));
                $rowCells = [];
                foreach ($rawCells as $cellStr) {
                    $tok = $this->extractPastedImageTokens(trim($cellStr));
                    $cText = $tok['text'];
                    $rowCells[] = [
                        'text' => $cText,
                        'html' => $cText !== '' ? '<p>' . e($cText) . '</p>' : '',
                        'image' => $tok['image'],
                        'extra_images' => $tok['extra_images'] ?? [],
                        'image_position' => $tok['image_position'],
                        'needs_image' => $tok['needs_image'],
                    ];
                }
                if (!empty($rowCells)) {
                    $pendingPipeRows[] = $rowCells;
                }
                continue;
            }

            // Tab-separated table rows copied directly from Microsoft Word / Google Docs / Excel
            // Exclude Word bullet lists ("▪\ttext"), 2-col numbered lists ("32.\tquestion"), and Latin/Arabic PG option lines ("A.\topt1\tB.\topt2" or "أ.\t...\tج.\t...")
            $tabEdgeClean = trim($noBidi, " \r\n");
            $isPgOptionTabLine = false;
            if (str_contains($tabEdgeClean, "\t")) {
                $rawTabCells = explode("\t", $tabEdgeClean);
                $colCount = count($rawTabCells);
                $firstTabText = trim($rawTabCells[0] ?? '');
                $secondTabText = trim($rawTabCells[1] ?? '');
                $thirdTabText = trim($rawTabCells[2] ?? '');
                $optStartRegex = '/^\(?' . self::OPTION_MARKER_REGEX . '(?:\s*\(\s*' . self::OPTION_MARKER_REGEX . '\s*\))?\s*[\.\)]/u';
                $isBulletTabRow = (bool) preg_match('/^(?:[▪•●○■□❖✓✔\-\*\+–—]|o)$/iu', $firstTabText);
                $isNumberedListTabRow = $colCount === 2 && preg_match('/^(?:soal\s*no\.?\s*|no\.?\s*)?\d{1,3}[\.\)]?$/iu', $firstTabText);
                $isPgOptionTabLine = (bool) (
                    (preg_match($optStartRegex, $firstTabText) && preg_match($optStartRegex, $secondTabText))
                    || ($colCount >= 3 && preg_match($optStartRegex, $firstTabText) && preg_match($optStartRegex, $thirdTabText))
                    || ($colCount === 2 && preg_match('/^\(?' . self::OPTION_MARKER_REGEX . '(?:\s*\(\s*' . self::OPTION_MARKER_REGEX . '\s*\))?\s*[\.\)]$/u', $firstTabText))
                );
                $hasAnyTabContent = count(array_filter($rawTabCells, fn($c) => trim($c) !== '')) >= 1;

                if ($colCount >= 2 && $hasAnyTabContent && !$isBulletTabRow && !$isNumberedListTabRow && !$isPgOptionTabLine) {
                    $flushBufferedTable($pendingPipeRows, ' | ');
                    $rowCells = [];
                    foreach ($rawTabCells as $cellStr) {
                        $tok = $this->extractPastedImageTokens(self::normalizeMathShorthandText(trim($cellStr)));
                        $cText = $tok['text'];
                        $rowCells[] = [
                            'text' => $cText,
                            'html' => $cText !== '' ? '<p>' . e($cText) . '</p>' : '',
                            'image' => $tok['image'],
                            'extra_images' => $tok['extra_images'] ?? [],
                            'image_position' => $tok['image_position'],
                            'needs_image' => $tok['needs_image'],
                        ];
                    }
                    $pendingTabRows[] = $rowCells;
                    continue;
                }
            }

            $flushBufferedTable($pendingPipeRows, ' | ');
            $flushBufferedTable($pendingTabRows, ' ');
            $paraRaw = trim(preg_replace('/\t+/u', $isPgOptionTabLine ? '  ' : ' ', $noBidi));
            $paraRaw = self::normalizeMathShorthandText($paraRaw);
            $tok = $this->extractPastedImageTokens($paraRaw);
            $paraText = $tok['text'];
            $blocks[] = [
                'kind' => 'paragraph',
                'text' => $paraText,
                'html' => $paraText !== '' ? e($paraText) : '',
                'image' => $tok['image'],
                'extra_images' => $tok['extra_images'] ?? [],
                'image_position' => $tok['image_position'],
                'needs_image' => $tok['needs_image'],
            ];
        }

        $flushBufferedTable($pendingPipeRows, ' | ');
        $flushBufferedTable($pendingTabRows, ' ');

        return $this->parseParagraphBlocks($blocks);
    }

    /**
     * Shared state-machine parser converting ordered text/html blocks into ExamQuestion payloads.
     */
    public function parseParagraphBlocks(array $blocks): array
    {
        $questions = [];
        $current = null;
        $lastTarget = null; // 'question' | 'option:A'..'option:E'
        $currentType = 'pg';
        $inQuestionsArea = false;
        $inAnswerKeySection = false;
        $inMatchingKeyBlock = false;
        $lastMatchingQuestionRange = null; // [startIdx, endIdx]
        $bottomKeys = []; // [qNum => answer]
        $warnings = [];

        $flushCurrent = function () use (&$current, &$questions) {
            if (!$current) {
                return;
            }
            $current = $this->finalizeQuestionItem($current);
            $questions[] = $current;
            $current = null;
        };

        $blocks = array_values($blocks);
        for ($idx = 0; $idx < count($blocks); $idx++) {
            $block = $blocks[$idx];
            if (($block['kind'] ?? '') === 'structured_table') {
                $inAnswerKeySection = false;
                $inMatchingKeyBlock = false;
                $beforeCount = count($questions);
                $this->consumeStructuredTableBlock(
                    $block['table_type'] ?? $currentType,
                    $block['items'] ?? [],
                    $block['raw_rows'] ?? [],
                    $current,
                    $questions,
                    $inQuestionsArea,
                    $currentType,
                    $lastTarget,
                    $flushCurrent
                );
                $afterCount = count($questions);
                if (($block['table_type'] ?? $currentType) === 'matching' && $afterCount > $beforeCount) {
                    $lastMatchingQuestionRange = [$beforeCount, $afterCount - 1];
                } else {
                    $lastMatchingQuestionRange = null;
                }
                continue;
            }

            if (($block['kind'] ?? '') === 'table_rows') {
                $rawRows = $block['rows'] ?? [];
                // Skip leading single-cell merged title/instruction row when classifying a multi-column structured table
                $classifiableRows = $rawRows;
                if (count($rawRows) >= 3 && count($rawRows[0] ?? []) === 1 && count($rawRows[1] ?? []) >= 2) {
                    $classifiableRows = array_slice($rawRows, 1);
                }
                $plainTableMeta = $this->classifyStructuredTable($classifiableRows, $currentType);
                if ($plainTableMeta !== null) {
                    $tblItems = $plainTableMeta['type'] === 'matching'
                        ? $this->parseMatchingTableRows($classifiableRows, $plainTableMeta)
                        : $this->parseTrueFalseTableRows($classifiableRows, $plainTableMeta);
                    if (!empty($tblItems)) {
                        $inAnswerKeySection = false;
                        $inMatchingKeyBlock = false;
                        $beforeCount = count($questions);
                        $this->consumeStructuredTableBlock(
                            $plainTableMeta['type'],
                            $tblItems,
                            $classifiableRows,
                            $current,
                            $questions,
                            $inQuestionsArea,
                            $currentType,
                            $lastTarget,
                            $flushCurrent
                        );
                        $afterCount = count($questions);
                        if ($plainTableMeta['type'] === 'matching' && $afterCount > $beforeCount) {
                            $lastMatchingQuestionRange = [$beforeCount, $afterCount - 1];
                        } else {
                            $lastMatchingQuestionRange = null;
                        }
                        continue;
                    }
                }
                if ($inMatchingKeyBlock || $inAnswerKeySection) {
                    foreach ($rawRows as $rRow) {
                        $joinedRow = trim(implode(' ', array_filter(array_map(fn($c) => trim((string) ($c['text'] ?? '')), $rRow), fn($t) => $t !== '')));
                        if ($joinedRow === '') continue;
                        if ($inMatchingKeyBlock) {
                            $this->applyMatchingKeyLine($joinedRow, $questions, $lastMatchingQuestionRange);
                        } else {
                            $this->parseBottomAnswerKeysLine($joinedRow, $bottomKeys, true);
                        }
                    }
                    continue;
                }
                if ($current && in_array($current['question_type'], ['pg', 'pg_complex'], true)) {
                    $pgTableOpts = $this->extractOptionsFromTableRows($rawRows);
                    if (!empty($pgTableOpts)) {
                        foreach ($pgTableOpts as $optL => $optV) {
                            $current['options'][$optL] = $optV;
                            $lastTarget = 'option:' . $optL;
                        }
                        continue;
                    }
                }
                if ($this->looksLikeArabicVocabularyTable($rawRows) || (in_array($currentType, ['short_answer', 'essay'], true) && (!$current || !empty($current['is_unnumbered_preamble'])))) {
                    if ($current && !empty($current['is_unnumbered_preamble']) && empty($current['question_image']) && !str_contains((string) ($current['question_text'] ?? ''), '<table') && !preg_match('/^(?:bacalah|simaklah|cermati)/iu', trim(strip_tags((string) ($current['question_text'] ?? ''))))) {
                        $current = null;
                    } else {
                        $flushCurrent();
                    }
                    $inQuestionsArea = true;
                    $targetTblType = in_array($currentType, ['short_answer', 'essay'], true) ? $currentType : 'short_answer';
                    $currentType = $targetTblType;
                    $lastTarget = null;
                    $nextNum = !empty($questions) ? (intval(end($questions)['question_number'] ?? 0) + 1) : 1;
                    $rowQuestions = $this->parseTableRowsAsQuestions($rawRows, $targetTblType, $nextNum);
                    foreach ($rowQuestions as $rq) {
                        $questions[] = $this->finalizeQuestionItem($rq);
                    }
                    continue;
                }

                // Preserve multi-row or multi-column stimulus data tables (e.g. No. 14 / No. 25 data tables) as HTML <table>
                if (count($rawRows) >= 2 || count($rawRows[0] ?? []) >= 2) {
                    $tableHtml = $this->renderTableRowsToHtml($rawRows);
                    if ($tableHtml !== '') {
                        if ($current && $lastTarget === 'question') {
                            $current['question_text'] = ($current['question_text'] ?? '') . $tableHtml;
                        } else {
                            if ($current) {
                                $flushCurrent();
                            }
                            $inQuestionsArea = true;
                            $nextNum = count($questions) + 1;
                            $current = $this->initEmptyQuestion($nextNum, $currentType, '', $tableHtml, null);
                            $current['question_text'] = $tableHtml;
                            $current['is_unnumbered_preamble'] = true;
                            $lastTarget = 'question';
                        }
                        continue;
                    }
                }

                // Otherwise splice flattened cell paragraphs back into the active block stream
                $flatBlocks = $this->flattenTableRowsToParagraphs($rawRows);
                if (!empty($flatBlocks)) {
                    array_splice($blocks, $idx + 1, 0, $flatBlocks);
                }
                continue;
            }

            // Split glued "Kunci Jawaban:" / "Kunci Jawaban (Skor Maksimal: X):" / "Kunci Jawaban: (Skor Maksimal: X)" appended onto end of stem/option without newline
            $rawBlockText = (string) ($block['text'] ?? '');
            if (($block['kind'] ?? '') === 'paragraph'
                && preg_match('/^(.+?)\s*(Kunci\s+Jawaban\s*(?:\([^)]*\)\s*[:=]|[:=]\s*(?:\([^)]*\))?).*)$/isu', $rawBlockText, $gluedKeyMatch)
                && trim($gluedKeyMatch[1]) !== ''
                && !preg_match('/^(?:kunci\s*jawaban|pedoman|kunci|jawaban)\b/iu', trim($gluedKeyMatch[1]))
            ) {
                $leftPart = trim($gluedKeyMatch[1]);
                $rightPart = trim($gluedKeyMatch[2]);
                array_splice($blocks, $idx + 1, 0, [
                    ['kind' => 'paragraph', 'text' => $leftPart, 'html' => e($leftPart), 'image' => $block['image'] ?? null],
                    ['kind' => 'paragraph', 'text' => $rightPart, 'html' => e($rightPart), 'image' => null],
                ]);
                continue;
            }

            // Split Word soft-breaks (Shift+Enter / <w:br/>) inside a single paragraph into individual line blocks
            if (($block['kind'] ?? '') === 'paragraph' && str_contains($rawBlockText, "\n")) {
                $subBlocks = $this->splitSoftBreakParagraphBlock($block);
                if (count($subBlocks) > 1) {
                    array_splice($blocks, $idx + 1, 0, $subBlocks);
                    continue;
                }
            }

            $rawLine = trim(preg_replace('/[\x{00A0}\x{200E}\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}\x{FEFF}]/u', ' ', $rawBlockText));
            $line = $this->normalizeLeadingArabicDigits($rawLine);
            $html = trim((string) ($block['html'] ?? ''));
            $image = $block['image'] ?? null;
            $blockImgPos = $block['image_position'] ?? null;
            $needsImage = !empty($block['needs_image']);

                if ($line === '' && !$image && !$needsImage && empty($block['extra_images'])) {
                    continue;
                }
                $extraImgs = array_values(array_filter(array_merge([$image], $block['extra_images'] ?? [])));

                // Preserve section context lines; attach standalone image lines into active question / key
                if ($line === '' && (!empty($extraImgs) || $needsImage)) {
                    if ($current && $lastTarget === 'correct_answer' && in_array($current['question_type'] ?? '', ['essay', 'short_answer'], true)) {
                        if (!empty($extraImgs)) {
                            $this->attachImagesToQuestion($current, $extraImgs, 'correct_answer');
                            $current['needs_key_image'] = false;
                        } elseif ($needsImage) {
                            $current['needs_key_image'] = true;
                        }
                        continue;
                    }
                    $currentAlreadyHasOptions = $current
                        && in_array($current['question_type'] ?? '', ['pg', 'pg_complex'], true)
                        && count(array_filter($current['options'] ?? [], fn($v) => trim((string) $v) !== '')) >= 2;
                    if ($currentAlreadyHasOptions) {
                        $flushCurrent();
                    }
                    if (!$current) {
                        $inQuestionsArea = true;
                        $nextNum = count($questions) + 1;
                        $firstImg = $extraImgs[0] ?? null;
                        $current = $this->initEmptyQuestion($nextNum, $currentType, '', '', $firstImg, $blockImgPos ?: 'above');
                        $current['question_text'] = '';
                        $current['is_unnumbered_preamble'] = true;
                        if ($needsImage && !$firstImg) {
                            $current['needs_image'] = true;
                        }
                        if (count($extraImgs) > 1) {
                            $this->attachImagesToQuestion($current, array_slice($extraImgs, 1), 'question');
                        }
                        $lastTarget = 'question';
                    } else {
                        if (!empty($extraImgs)) {
                            $wasEmpty = empty($current['question_image']);
                            $this->attachImagesToQuestion($current, $extraImgs, 'question');
                            if ($wasEmpty) {
                                $current['image_position'] = $blockImgPos ?: (!empty($current['is_unnumbered_preamble']) && trim(strip_tags((string) ($current['question_text'] ?? ''))) === '' ? 'above' : 'below');
                            }
                            $current['needs_image'] = false;
                        } elseif ($needsImage && empty($current['question_image'])) {
                            $current['needs_image'] = true;
                            $current['image_position'] = $blockImgPos ?: (!empty($current['is_unnumbered_preamble']) && trim(strip_tags((string) ($current['question_text'] ?? ''))) === '' ? 'above' : 'below');
                        }
                    }
                    continue;
                }

            // Skip horizontal divider lines (e.g. "______", "------") and banner/template guide lines and closing footer instructions
            if (preg_match('/^[_\-=─━]{5,}$/u', $line) || $this->isTemplateNoiseLine($line) || $this->isFooterClosingLine($line)) {
                continue;
            }

            // Exit post-table matching key block or bottom answer key section when a new Section Header or Question starts
            $detectedSectionType = $this->detectSectionHeaderType($line);
            if ($detectedSectionType !== null) {
                if ($inAnswerKeySection) {
                    // Stay inside bottom answer key section if the upcoming line/table is still numbered answer keys (e.g. "I. PILIHAN GANDA\n1. B")
                    for ($la = $idx + 1; $la < count($blocks); $la++) {
                        $laKind = $blocks[$la]['kind'] ?? '';
                        if ($laKind === 'paragraph') {
                            $laText = $this->normalizeLeadingArabicDigits(trim((string) ($blocks[$la]['text'] ?? '')));
                            if ($laText === '') continue;
                            if ($this->looksLikeBottomAnswerKeyLine($laText)) {
                                continue 2;
                            }
                            break;
                        }
                        if ($laKind === 'table_rows') {
                            if ($this->looksLikeBottomAnswerKeyTable($blocks[$la]['rows'] ?? [])) {
                                continue 2;
                            }
                            break;
                        }
                    }
                }
                $inAnswerKeySection = false;
                $inMatchingKeyBlock = false;
                $lastMatchingQuestionRange = null;
                $flushCurrent();
                $currentType = $detectedSectionType;
                $inQuestionsArea = true;
                $lastTarget = null;
                continue;
            }

            if ($inMatchingKeyBlock) {
                if ($this->applyMatchingKeyLine($line, $questions, $lastMatchingQuestionRange)) {
                    continue;
                }
                if ($this->isQuestionStartLine($line, null, $questions)) {
                    $inMatchingKeyBlock = false;
                    $lastMatchingQuestionRange = null;
                    // Fall through to question start handling below
                } else {
                    continue;
                }
            }

            // Detect Keterangan / KUNCI JAWABAN header:
            // - In matching/TF section or right after a matching table -> per-table matching key / explanation block
            // - Inside an active PG/PGK question when the next line is the key value (not a new numbered list) -> assign to $current
            // - Inside an active Essay/Short Answer question -> treat as that question's own answer key UNLESS followed by numbered bottom keys
            // - Otherwise -> bottom key section (unless later lines start a real question)
            if (mb_strlen($line) <= 90 && preg_match('/^(?:[IVX]+\.\s*|\[\s*)?(?:keterangan\s+kunci\s+jawaban(?:\s+.*)?|kunci\s+jawaban(?:\s+(?:pilihan\s+ganda|pgk?|menjodohkan|isian(?:\s+singkat)?|essay|uraian|soal|lengkap|asas|asts|pas|pat|pts|bahasa\s+arab|[\p{L}\d\s\/\-]{1,35}))?|pembahasan(?:\s+(?:dan|&)\s+kunci\s+jawaban|\s+kunci\s+jawaban)?)(?:\s*\])?\s*:?$/iu', $line)) {
                if (in_array($currentType, ['matching', 'true_false'], true) || ($lastMatchingQuestionRange !== null && !$current)) {
                    if ($current) {
                        $curPlain = trim(strip_tags((string) ($current['question_text'] ?? '')));
                        if (!empty($current['matching_right_text'])
                            || empty($current['is_unnumbered_preamble'])
                            || str_contains((string) ($current['question_text'] ?? ''), '<table')
                            || !empty($current['question_image'])
                            || ($curPlain !== '' && !$this->isSectionSubInstructionLine($curPlain) && !$this->isMatchingTableHeaderLine($curPlain))
                        ) {
                            $flushCurrent();
                        } else {
                            $current = null;
                        }
                    }
                    if ($lastMatchingQuestionRange === null && !empty($questions)) {
                        $mStart = null;
                        for ($qi = count($questions) - 1; $qi >= 0; $qi--) {
                            if (($questions[$qi]['question_type'] ?? '') === 'matching') {
                                $mStart = $qi;
                            } elseif ($mStart !== null) {
                                break;
                            }
                        }
                        if ($mStart !== null) {
                            $lastMatchingQuestionRange = [$mStart, count($questions) - 1];
                        }
                    }
                    $inMatchingKeyBlock = true;
                    continue;
                }
                if ($current && in_array($current['question_type'], ['pg', 'pg_complex'], true)) {
                    for ($la = $idx + 1; $la < count($blocks); $la++) {
                        if (($blocks[$la]['kind'] ?? '') === 'paragraph') {
                            $laText = $this->normalizeLeadingArabicDigits(trim((string) ($blocks[$la]['text'] ?? '')));
                            if ($laText === '') continue;
                            if (!$this->isQuestionStartLine($laText, null, $questions) && !$this->looksLikeBottomAnswerKeyLine($laText) && $this->detectSectionHeaderType($laText) === null) {
                                $lastTarget = 'correct_answer';
                                continue 2;
                            }
                            break;
                        }
                        break;
                    }
                }
                if ($current && in_array($current['question_type'], ['essay', 'short_answer'], true)) {
                    // Look ahead: if the next non-empty block is a bottom numbered answer key list/table ("1. B", "1. ب (B)..."), exit Essay into bottom key section!
                    $nextIsBottomKeyList = false;
                    for ($la = $idx + 1; $la < count($blocks); $la++) {
                        if (($blocks[$la]['kind'] ?? '') === 'paragraph') {
                            $laText = $this->normalizeLeadingArabicDigits(trim((string) ($blocks[$la]['text'] ?? '')));
                            if ($laText === '') continue;
                            $nextIsBottomKeyList = $this->looksLikeBottomAnswerKeyLine($laText) || $this->detectSectionHeaderType($laText) !== null;
                            break;
                        }
                        if (($blocks[$la]['kind'] ?? '') === 'table_rows') {
                            $nextIsBottomKeyList = $this->looksLikeBottomAnswerKeyTable($blocks[$la]['rows'] ?? []);
                            break;
                        }
                    }
                    if (!$nextIsBottomKeyList) {
                        $lastTarget = 'correct_answer';
                        continue;
                    }
                }
                $flushCurrent();
                $inAnswerKeySection = true;
                continue;
            }

            if ($currentType === 'matching' && $this->isMatchingTableHeaderLine($line)) {
                continue;
            }

            if ($inAnswerKeySection) {
                $existingNums = array_map(fn($q) => intval($q['question_number'] ?? 0), $questions);
                $isExistingBottomKeyNum = preg_match('/^(\d{1,3})\s*[\.\)\:\-]\s*(\S.+)$/u', $line, $ebm)
                    && in_array(intval($ebm[1]), $existingNums, true)
                    && !preg_match('/[?؟]\s*$/u', trim($ebm[2]));
                if (!$this->looksLikeBottomAnswerKeyLine($line) && !$isExistingBottomKeyNum && $this->isQuestionStartLine($line, null, $questions)) {
                    $inAnswerKeySection = false;
                } else {
                    $this->parseBottomAnswerKeysLine($line, $bottomKeys, $isExistingBottomKeyNum);
                    continue;
                }
            }

            // Skip cover instruction sentences before questions start
            if (!$inQuestionsArea && empty($questions) && !$current && $this->isCoverInstructionLine($line)) {
                continue;
            }

            // Detect post-table per-number metadata line: [No. 4 | Materi: ... | Indikator: ...]
            if (!$current && !empty($questions) && preg_match('/^\[\s*No\.?\s*(\d+)\s*\|(.+)\]$/iu', $line, $metaNoMatch)) {
                $targetNo = intval($metaNoMatch[1]);
                for ($qi = count($questions) - 1; $qi >= 0; $qi--) {
                    if (intval($questions[$qi]['question_number']) === $targetNo) {
                        $this->tryApplyMetadataLine('[' . $metaNoMatch[2] . ']', $questions[$qi]);
                        break;
                    }
                }
                continue;
            }

            // Detect metadata tags ([Kunci: ...], [Materi: ...], [Indikator: ...], [Level: ...])
            if ($current && $this->tryApplyMetadataLine($line, $current, $lastTarget)) {
                continue;
            }

            // Detect question start: e.g. "1. Alquran...", "No. 1. ..."
            if ($this->isQuestionStartLine($line, $current, $questions)) {
                preg_match('/^(?:soal\s*no\.?\s*|no\.?\s*)?(\d{1,3})\s*[\.\)]\s*(.*)$/iu', $line, $m);
                $qNum = intval($m[1]);
                $qRestPlain = trim($m[2] ?? '');

                $preambleHtml = '';
                $preambleImg = null;
                $preambleImgPos = null;
                $preambleNeedsImg = false;
                if ($current && !empty($current['is_unnumbered_preamble']) && empty(array_filter($current['options'] ?? [], fn($v) => trim((string) $v) !== ''))) {
                    $preambleHtml = trim((string) ($current['question_text'] ?? ''));
                    $preambleImg = $current['question_image'] ?? null;
                    $preambleImgPos = $current['image_position'] ?? null;
                    $preambleNeedsImg = !empty($current['needs_image']);
                    $current = null;
                } else {
                    $flushCurrent();
                }
                $inQuestionsArea = true;

                // Strip prefix from HTML too
                $qRestHtml = $this->stripNumberPrefixFromHtml($html, $qRestPlain);

                $resolvedImgPos = 'below';
                if ($image) {
                    $resolvedImgPos = $blockImgPos ?: 'right';
                } elseif ($preambleImg) {
                    $resolvedImgPos = $preambleImgPos ?: 'above';
                } elseif ($needsImage) {
                    $resolvedImgPos = $blockImgPos ?: 'right';
                } elseif ($preambleNeedsImg) {
                    $resolvedImgPos = $preambleImgPos ?: 'above';
                }
                $current = $this->initEmptyQuestion($qNum, $currentType, $qRestPlain, $qRestHtml, $image ?: $preambleImg, $resolvedImgPos);
                if (($needsImage || $preambleNeedsImg) && empty($current['question_image'])) {
                    $current['needs_image'] = true;
                }
                if ($image && $preambleImg) {
                    $this->attachImagesToQuestion($current, [$image], 'question');
                }
                $extraBlockImgs = array_slice($extraImgs, $image ? 1 : 0);
                if (!empty($extraBlockImgs)) {
                    $this->attachImagesToQuestion($current, $extraBlockImgs, 'question');
                }
                $lastTarget = 'question';

                // Check if options A/B/C/D (or Arabic أ/ب/ج/د) happened to be on the exact same line after question text
                if (in_array($currentType, ['pg', 'pg_complex'], true) && $this->hasInlineOptionsSequence($qRestPlain)) {
                    $this->splitInlineOptionsIntoQuestion($current, $qRestPlain, false);
                    $lastTarget = 'option:D';
                } elseif ($currentType === 'matching' && ($inlineMatch = $this->parseInlineMatchingStatement($qRestPlain)) !== null) {
                    $current['question_text'] = '<p>' . e($inlineMatch['left']) . '</p>';
                    $current['correct_answer'] = $inlineMatch['key'] ?? $inlineMatch['right_letter'];
                    $current['matching_right_letter'] = $inlineMatch['right_letter'];
                    $current['matching_right_text'] = $inlineMatch['right_text'];
                    $lastTarget = 'matching_row';
                }
                if ($preambleHtml !== '') {
                    $current['question_text'] = $preambleHtml . ($current['question_text'] ?? '');
                }
                continue;
            }

            // Detect flattened plain-text matching rows & trailing distractor options inside active matching section
            if ($currentType === 'matching') {
                if (($inlineMatch = $this->parseInlineMatchingStatement($line)) !== null) {
                    $inQuestionsArea = true;
                    if ($current && !empty($current['matching_right_text'])) {
                        $flushCurrent();
                    }
                    if (!$current || !empty($current['is_unnumbered_preamble'])) {
                        $nextNum = !empty($questions)
                            ? (intval(end($questions)['question_number'] ?? 0) + 1)
                            : 1;
                        $current = $this->initEmptyQuestion($nextNum, 'matching', $inlineMatch['left'], e($inlineMatch['left']), $image);
                    } else {
                        $current['question_text'] = '<p>' . e($inlineMatch['left']) . '</p>';
                        if ($image && empty($current['question_image'])) {
                            $current['question_image'] = $image;
                        }
                    }
                    $current['correct_answer'] = $inlineMatch['key'] ?? $inlineMatch['right_letter'];
                    $current['matching_right_letter'] = $inlineMatch['right_letter'];
                    $current['matching_right_text'] = $inlineMatch['right_text'];
                    $lastTarget = 'matching_row';
                    continue;
                }
                // Skip standalone trailing right-column distractor options like "F. Makmum Muwafiq"
                if ((($current && !empty($current['matching_right_text'])) || (!$current && $lastMatchingQuestionRange !== null))
                    && preg_match('/^\(?[A-Za-z]\s*[\.\)]\s+\S+/u', $line)
                ) {
                    continue;
                }
                // Even if user omitted the "Keterangan Kunci Jawaban Menjodohkan:" heading, absorb bulleted matching key notes (e.g. "▪ 36 — C (Azan): ...") instead of creating a zombie question
                if (preg_match('/^[▪•●\-\*]\s*\d{1,3}\s*(?:->|=>|→|—|–)\s*[A-Za-z]\b/u', $line)) {
                    if ($current && (!empty($current['matching_right_text']) || empty($current['is_unnumbered_preamble']))) {
                        $flushCurrent();
                    }
                    if ($lastMatchingQuestionRange === null && !empty($questions)) {
                        $mStart = null;
                        for ($qi = count($questions) - 1; $qi >= 0; $qi--) {
                            if (($questions[$qi]['question_type'] ?? '') === 'matching') {
                                $mStart = $qi;
                            } elseif ($mStart !== null) {
                                break;
                            }
                        }
                        if ($mStart !== null) {
                            $lastMatchingQuestionRange = [$mStart, count($questions) - 1];
                        }
                    }
                    $this->applyMatchingKeyLine($line, $questions, $lastMatchingQuestionRange);
                    continue;
                }
            }

            // Detect option lines inside PG / PGK (supports single "A. ..." or multi "A. ...   B. ...")
            if ($current && in_array($current['question_type'], ['pg', 'pg_complex'], true)) {
                $parsedOpts = $this->tryParseOptionLine($line, $html);
                if (!empty($parsedOpts)) {
                    foreach ($parsedOpts as $letter => $optVal) {
                        $current['options'][$letter] = $optVal;
                        $lastTarget = 'option:' . $letter;
                    }
                    continue;
                }
            }

            // Detect start of a new reading stimulus / wacana meant for upcoming questions (so it does not append into previous option D)
            if ($current && empty($current['is_unnumbered_preamble']) && $this->shouldDetachUpcomingPassage($line, $current)) {
                $flushCurrent();
            }

            // If we reach text before any question started: skip section sub-instructions (e.g. "Pilihlah satu jawaban...")
            if (!$current) {
                if ($this->isSectionSubInstructionLine($line)) {
                    continue;
                }
                $inQuestionsArea = true;
                $nextNum = count($questions) + 1;
                $current = $this->initEmptyQuestion($nextNum, $currentType, $line, $html ?: e($line), $image, $blockImgPos ?: 'right');
                if ($needsImage && empty($current['question_image'])) {
                    $current['needs_image'] = true;
                }
                $current['is_unnumbered_preamble'] = true;
                $lastTarget = 'question';
                continue;
            }

            // Append continuation line to previous option or question body
            if ($lastTarget && str_starts_with($lastTarget, 'option:')) {
                $optLetter = substr($lastTarget, 7);
                $existing = $current['options'][$optLetter] ?? '';
                $mergedText = trim($existing . ' ' . $line);
                $splitMap = $this->splitSequentialInlineOptions($optLetter, $mergedText);
                foreach ($splitMap as $lKey => $lVal) {
                    $current['options'][$lKey] = $lVal;
                    $lastTarget = 'option:' . $lKey;
                }
            } elseif ($lastTarget === 'correct_answer') {
                if (in_array($current['question_type'], ['pg', 'pg_complex'], true)) {
                    $current['correct_answer'] = $this->normalizeAnswerKeyForType($current['question_type'], $line);
                    $lastTarget = null;
                } else {
                    $existingKey = trim((string) ($current['correct_answer'] ?? ''));
                    $current['correct_answer'] = $existingKey !== '' ? ($existingKey . "\n" . $line) : $line;
                    if (!empty($extraImgs)) {
                        $this->attachImagesToQuestion($current, $extraImgs, 'correct_answer');
                    } elseif ($needsImage) {
                        $current['needs_key_image'] = true;
                    }
                }
            } else {
                // Skip pure instruction sub-heading inside section like "Pilihlah salah satu jawaban..."
                if ($this->isSectionSubInstructionLine($line) && trim(strip_tags($current['question_text'])) === '') {
                    continue;
                }
                // Check if this continuation line contains post-table stem + inline A. B. C. D. options (e.g. "adalah ....A. ...B. ...")
                if (in_array($current['question_type'], ['pg', 'pg_complex'], true) && $this->hasInlineOptionsSequence($line)) {
                    $this->splitInlineOptionsIntoQuestion($current, $line, true);
                    $lastTarget = 'option:D';
                } else {
                    $current['question_text'] = $this->appendHtmlParagraph($current['question_text'], $html ?: e($line));
                }
                if (!empty($extraImgs)) {
                    $wasEmpty = empty($current['question_image']);
                    $this->attachImagesToQuestion($current, $extraImgs, 'question');
                    if ($wasEmpty) {
                        $current['image_position'] = $blockImgPos ?: 'right';
                    }
                    $current['needs_image'] = false;
                } elseif ($needsImage && empty($current['question_image'])) {
                    $current['needs_image'] = true;
                    $current['image_position'] = $blockImgPos ?: 'right';
                }
            }
        }

        $flushCurrent();

        // Apply bottom answer key section if present & guarantee unique sequential numbers across sections
        $usedNumbers = [];
        $nextAutoNum = 1;
        foreach ($questions as &$q) {
            $num = intval($q['question_number'] ?? 0);
            if ($num < 1 || isset($usedNumbers[$num])) {
                while (isset($usedNumbers[$nextAutoNum])) {
                    $nextAutoNum++;
                }
                $num = $nextAutoNum;
                $q['question_number'] = $num;
            }
            $usedNumbers[$num] = true;
            if ($num >= $nextAutoNum) {
                $nextAutoNum = $num + 1;
            }

            if (!empty($bottomKeys) && isset($bottomKeys[$num]) && empty($q['correct_answer'])) {
                $q['correct_answer'] = $this->normalizeAnswerKeyForType($q['question_type'], $bottomKeys[$num]);
                if ($q['question_type'] === 'true_false') {
                    $q['options'] = ['mode' => 'single', 'answer' => $q['correct_answer']];
                } elseif ($q['question_type'] === 'matching' && is_array($q['options'])) {
                    $q['options']['key'] = $q['correct_answer'];
                }
            }
        }
        unset($q);

        // Validation warnings for preview UI
        foreach ($questions as $q) {
            if (in_array($q['question_type'], ['pg', 'pg_complex'], true)) {
                $filledOpts = collect($q['options'] ?? [])->filter(fn($v) => trim((string) $v) !== '')->count();
                if ($filledOpts < 2) {
                    $warnings[] = "No. {$q['question_number']}: Pilihan jawaban kurang dari 2 opsi.";
                }
            }
            if (!empty($q['needs_image']) && empty($q['question_image'])) {
                $warnings[] = "No. {$q['question_number']}: Gambar dari Word desktop tidak dapat diambil otomatis oleh browser — silakan tempel (Ctrl+V) atau pilih gambar pada kartu No. {$q['question_number']}.";
            } elseif (trim(strip_tags((string) $q['question_text'])) === '' && empty($q['question_image'])) {
                $warnings[] = "No. {$q['question_number']}: Teks soal masih kosong.";
            }
            if (!empty($q['needs_key_image'])) {
                $warnings[] = "No. {$q['question_number']}: Gambar pada kunci jawaban dari Word desktop tidak dapat diambil otomatis oleh browser — silakan tempel (Ctrl+V) atau pilih gambar kunci No. {$q['question_number']}.";
            }
        }

        $typeCounts = [];
        foreach ($questions as $q) {
            $t = $q['question_type'] ?: 'pg';
            $typeCounts[$t] = ($typeCounts[$t] ?? 0) + 1;
        }

        return [
            'questions' => array_values($questions),
            'warnings' => $warnings,
            'total_parsed' => count($questions),
            'type_counts' => $typeCounts,
        ];
    }

    private function consumeStructuredTableBlock(
        string $tableType,
        array $tblItems,
        array $rawRows,
        ?array &$current,
        array &$questions,
        bool &$inQuestionsArea,
        string &$currentType,
        ?string &$lastTarget,
        callable $flushCurrent
    ): void {
        $pendingStimulus = null;
        $hasNumberedParent = $current && empty($current['is_unnumbered_preamble']);
        $firstTblNum = intval($tblItems[0]['question_number'] ?? 0);
        $continuesParentSequence = $hasNumberedParent
            && count($tblItems) > 1
            && $firstTblNum > 0
            && $firstTblNum === (intval($current['question_number'] ?? 0) + 1);

        if ($hasNumberedParent && $tableType === 'matching' && !empty($tblItems) && !$continuesParentSequence) {
            if (count($tblItems) === 1) {
                $rowItem = $tblItems[0];
                $parentPlain = trim(strip_tags((string) ($current['question_text'] ?? '')));
                $rowPlain = trim(strip_tags((string) ($rowItem['question_text'] ?? '')));

                $current['question_type'] = 'matching';
                $current['matching_right_text'] = $rowItem['matching_right_text'] ?? '';
                $current['correct_answer'] = $rowItem['correct_answer'] ?? 'A';
                $current['score_weight'] = self::DEFAULT_WEIGHTS['matching'] ?? 3.00;
                if (empty($current['question_image']) && !empty($rowItem['question_image'])) {
                    $current['question_image'] = $rowItem['question_image'];
                }

                if ($rowPlain !== '') {
                    if ($parentPlain === '' || preg_match('/^(?:pasangkan|jodohkan|cocokkan|tarik\s+garis|tentukan\s+pasangan)/iu', $parentPlain)) {
                        if ($parentPlain !== '' && count($questions) === 0) {
                            $current['stimulus'] = trim((string) ($current['question_text'] ?? ''));
                        }
                        $current['question_text'] = $rowItem['question_text'];
                    } else {
                        $current['question_text'] = trim((string) ($current['question_text'] ?? '')) . $rowItem['question_text'];
                    }
                }

                $questions[] = $this->finalizeQuestionItem($current);
                $current = null;
                $inQuestionsArea = true;
                $currentType = 'matching';
                $lastTarget = null;
                return;
            }

            // Multiple rows under one numbered question -> merge into 1 matrix-mode matching question
            $sortedRightByLetter = [];
            foreach ($tblItems as $pIdx => $rowItem) {
                $rLetter = strtoupper(trim((string) ($rowItem['matching_right_letter'] ?? chr(65 + $pIdx))));
                $rText = trim((string) ($rowItem['matching_right_text'] ?? ''));
                if ($rText !== '' && !isset($sortedRightByLetter[$rLetter])) {
                    $sortedRightByLetter[$rLetter] = $rText;
                }
            }
            ksort($sortedRightByLetter);
            $rightOrdered = array_values($sortedRightByLetter);

            $pairs = [];
            $keyTokens = [];
            foreach ($tblItems as $pIdx => $rowItem) {
                $leftPlain = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string) ($rowItem['question_text'] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
                $rightPlain = $rightOrdered[$pIdx] ?? trim((string) ($rowItem['matching_right_text'] ?? ''));
                $ansKey = strtoupper(substr(trim((string) ($rowItem['correct_answer'] ?? chr(65 + $pIdx))), 0, 1)) ?: chr(65 + $pIdx);
                $pairs[] = [
                    'left' => $leftPlain,
                    'right' => $rightPlain,
                    'key' => $ansKey,
                ];
                $keyTokens[] = ($pIdx + 1) . '-' . $ansKey;
            }

            $current['question_type'] = 'matching';
            $current['options'] = [
                'mode' => 'matrix',
                'pairs' => $pairs,
            ];
            $current['correct_answer'] = implode(', ', $keyTokens);
            $current['score_weight'] = self::DEFAULT_WEIGHTS['matching'] ?? 3.00;
            $questions[] = $this->finalizeQuestionItem($current);
            $current = null;
            $inQuestionsArea = true;
            $currentType = 'matching';
            $lastTarget = null;
            return;
        }

        if ($current && !empty($current['is_unnumbered_preamble'])) {
            $pendingStimulus = trim((string) ($current['question_text'] ?? ''));
            $current = null;
        } else {
            $flushCurrent();
        }

        $inQuestionsArea = true;
        $currentType = $tableType;
        $lastTarget = null;
        if ($pendingStimulus !== null && $pendingStimulus !== '' && !empty($tblItems)) {
            $tblItems[0]['stimulus'] = $pendingStimulus;
        }
        foreach ($tblItems as $tblItem) {
            $questions[] = $this->finalizeQuestionItem($tblItem);
        }
    }

    /**
     * Parse post-table matching key lines like:
     *   "Jumlah pemain ... -> B. 11 Orang"
     *   "1. Jumlah pemain ... -> B"
     *   "1 -> B"
     * and apply them back to the just-parsed matching question(s).
     */
    private function applyMatchingKeyLine(string $line, array &$questions, ?array $range): bool
    {
        if ($range === null) {
            return false;
        }
        if (!preg_match('/^(?:[▪•●\-\*]\s*)?(.+?)\s*(?:->|=>|→|—|–)\s*(.+)$/u', $line, $m)) {
            return false;
        }

        $leftPart = trim($m[1]);
        $rightPart = trim($m[2]);
        if (!preg_match('/^\(?([A-Za-z])(?:\s*[\.\)\(\s:]|$)/u', $rightPart, $rm)) {
            return false;
        }
        $ansLetter = strtoupper($rm[1]);

        $norm = fn (string $s) => strtolower(trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', html_entity_decode(strip_tags($s), ENT_QUOTES | ENT_HTML5, 'UTF-8'))));
        $leftClean = preg_replace('/^\d{1,3}\s*[\.\)]\s*/u', '', $leftPart);
        $leftNorm = $norm((string) $leftClean);

        [$startIdx, $endIdx] = $range;
        for ($qi = $startIdx; $qi <= $endIdx; $qi++) {
            if (!isset($questions[$qi]) || ($questions[$qi]['question_type'] ?? '') !== 'matching') {
                continue;
            }
            $opts = is_array($questions[$qi]['options']) ? $questions[$qi]['options'] : [];

            // Matrix matching question (1 question -> N pairs)
            if (($opts['mode'] ?? '') === 'matrix' && !empty($opts['pairs'])) {
                $pairs = $opts['pairs'];
                $matchedPairIdx = null;
                if (preg_match('/^(\d{1,3})$/', $leftPart, $numOnly)) {
                    $idxCand = intval($numOnly[1]) - 1;
                    if (isset($pairs[$idxCand])) {
                        $matchedPairIdx = $idxCand;
                    }
                }
                if ($matchedPairIdx === null && $leftNorm !== '') {
                    foreach ($pairs as $pIdx => $pair) {
                        $pNorm = $norm((string) ($pair['left'] ?? ''));
                        if ($pNorm !== '' && ($pNorm === $leftNorm || str_contains($pNorm, $leftNorm) || str_contains($leftNorm, $pNorm))) {
                            $matchedPairIdx = $pIdx;
                            break;
                        }
                    }
                }
                if ($matchedPairIdx !== null) {
                    $pairs[$matchedPairIdx]['key'] = $ansLetter;
                    $questions[$qi]['options']['pairs'] = $pairs;
                    $keyTokens = [];
                    foreach ($pairs as $pIdx => $pair) {
                        $k = strtoupper(substr(trim((string) ($pair['key'] ?? chr(65 + $pIdx))), 0, 1)) ?: chr(65 + $pIdx);
                        $keyTokens[] = ($pIdx + 1) . '-' . $k;
                    }
                    $questions[$qi]['correct_answer'] = implode(', ', $keyTokens);
                    return true;
                }
            } else {
                // Single-mode matching question
                $qNorm = $norm((string) ($questions[$qi]['question_text'] ?? ''));
                $matchesNum = preg_match('/^(\d{1,3})$/', $leftPart, $numOnly) && intval($numOnly[1]) === intval($questions[$qi]['question_number'] ?? 0);
                if ($matchesNum || ($qNorm !== '' && $leftNorm !== '' && ($qNorm === $leftNorm || str_contains($qNorm, $leftNorm) || str_contains($leftNorm, $qNorm)))) {
                    $questions[$qi]['correct_answer'] = $ansLetter;
                    if (isset($questions[$qi]['options']) && is_array($questions[$qi]['options'])) {
                        $questions[$qi]['options']['key'] = $ansLetter;
                    }
                    return true;
                }
            }
        }

        return false;
    }

    // -------------------------------------------------------------------------
    // DOCX XML Building Helpers
    // -------------------------------------------------------------------------

    private function buildHeaderBannerXml(string $title, string $subtitle): string
    {
        return '<w:p><w:pPr><w:jc w:val="center"/><w:spacing w:after="60"/></w:pPr>'
            . '<w:r><w:rPr><w:b/><w:sz w:val="28"/><w:color w:val="065F46"/></w:rPr>'
            . '<w:t xml:space="preserve">' . $this->xmlEsc($title) . '</w:t></w:r></w:p>'
            . '<w:p><w:pPr><w:jc w:val="center"/><w:spacing w:after="160"/>'
            . '<w:pBdr><w:bottom w:val="single" w:sz="12" w:space="6" w:color="059669"/></w:pBdr></w:pPr>'
            . '<w:r><w:rPr><w:b/><w:sz w:val="20"/><w:color w:val="334155"/></w:rPr>'
            . '<w:t xml:space="preserve">' . $this->xmlEsc($subtitle) . '</w:t></w:r></w:p>';
    }

    private function buildInstructionBoxXml(array $lines): string
    {
        $xml = '';
        foreach ($lines as $idx => $line) {
            $isBold = $idx === 0;
            $xml .= '<w:p><w:pPr><w:spacing w:before="20" w:after="40"/>'
                . '<w:shd w:val="clear" w:color="auto" w:fill="F1F5F9"/></w:pPr>'
                . '<w:r><w:rPr>' . ($isBold ? '<w:b/>' : '<w:i/>') . '<w:sz w:val="18"/><w:color w:val="475569"/></w:rPr>'
                . '<w:t xml:space="preserve">' . $this->xmlEsc($line) . '</w:t></w:r></w:p>';
        }
        $xml .= '<w:p><w:pPr><w:spacing w:after="120"/></w:pPr></w:p>';
        return $xml;
    }

    private function buildSectionHeaderXml(string $roman, string $label, string $tag, string $desc): string
    {
        return '<w:p><w:pPr><w:spacing w:before="200" w:after="40"/></w:pPr>'
            . '<w:r><w:rPr><w:b/><w:sz w:val="24"/><w:color w:val="0F172A"/></w:rPr>'
            . '<w:t xml:space="preserve">' . $this->xmlEsc("{$roman}. {$label} {$tag}") . '</w:t></w:r></w:p>'
            . '<w:p><w:pPr><w:spacing w:after="100"/></w:pPr>'
            . '<w:r><w:rPr><w:i/><w:sz w:val="20"/><w:color w:val="475569"/></w:rPr>'
            . '<w:t xml:space="preserve">' . $this->xmlEsc($desc) . '</w:t></w:r></w:p>';
    }

    private function buildSampleTemplateBodyXml(): string
    {
        $samples = [
            new ExamQuestion([
                'question_number' => 1,
                'question_type' => 'pg',
                'question_text' => '<p>Alquran berasal dari kata قَرَأَ – يَقْرَأُ – قُرْآنًا yang artinya "bacaan". Pengertian Al-Qur\'an yang tepat adalah ....</p>',
                'options' => ['A' => 'Perkataan para sahabat Nabi', 'B' => 'Firman Allah Swt. yang diturunkan kepada Nabi Muhammad saw.', 'C' => 'Kumpulan cerita para nabi', 'D' => 'Kitab yang disusun oleh ulama'],
                'correct_answer' => 'B',
                'score_weight' => 1,
                'material' => 'Pengertian Al-Qur\'an',
                'indicator' => 'Siswa mampu menjelaskan pengertian Al-Qur\'an secara istilah dengan benar.',
                'cognitive_level' => 'L1',
                'difficulty_level' => 'mudah',
            ]),
            new ExamQuestion([
                'question_number' => 2,
                'question_type' => 'pg',
                'question_text' => '<p>Hasil dari operasi hitung 25 + 15 &times; 2 adalah ....</p>',
                'options' => ['A' => '55', 'B' => '80', 'C' => '65', 'D' => '70'],
                'correct_answer' => 'A',
                'score_weight' => 1,
                'material' => 'Operasi Hitung Campuran',
                'indicator' => 'Siswa dapat menghitung hasil operasi campuran bilangan bulat.',
                'cognitive_level' => 'L1',
                'difficulty_level' => 'mudah',
            ]),
            new ExamQuestion([
                'question_number' => 3,
                'question_type' => 'pg_complex',
                'question_text' => '<p>Manakah di antara perilaku berikut yang mencerminkan sifat amanah? (Pilih lebih dari satu jawaban)</p>',
                'options' => ['A' => 'Menjaga rahasia teman dengan baik', 'B' => 'Mengabaikan tugas kelompok', 'C' => 'Menyampaikan pesan guru kepada orang tua apa adanya', 'D' => 'Mengambil barang teman tanpa izin'],
                'correct_answer' => 'A,C',
                'score_weight' => 3,
                'material' => 'Akhlak Terpuji',
                'indicator' => 'Siswa mampu mengidentifikasi contoh perilaku amanah dalam kehidupan sehari-hari.',
                'cognitive_level' => 'L2',
                'difficulty_level' => 'sedang',
            ]),
            new ExamQuestion([
                'question_number' => 4,
                'question_type' => 'true_false',
                'question_text' => '<p>Shalat fardhu lima waktu hukumnya wajib \'ain bagi setiap muslim yang mukallaf. (Benar / Salah)</p>',
                'options' => ['mode' => 'single', 'answer' => 'B'],
                'correct_answer' => 'B',
                'score_weight' => 2,
                'material' => 'Ketentuan Shalat',
                'indicator' => 'Siswa dapat menentukan kebenaran hukum pelaksanaan shalat fardhu.',
                'cognitive_level' => 'L1',
                'difficulty_level' => 'mudah',
            ]),
            new ExamQuestion([
                'question_number' => 5,
                'question_type' => 'matching',
                'question_text' => '<p>Malaikat yang bertugas menyampaikan wahyu kepada para nabi dan rasul.</p>',
                'options' => ['mode' => 'single', 'right_text' => 'Malaikat Jibril', 'key' => 'A'],
                'correct_answer' => 'A',
                'score_weight' => 3,
                'material' => 'Iman kepada Malaikat',
                'indicator' => 'Siswa mampu memasangkan nama malaikat dan tugasnya.',
                'cognitive_level' => 'L2',
                'difficulty_level' => 'sedang',
            ]),
            new ExamQuestion([
                'question_number' => 6,
                'question_type' => 'short_answer',
                'question_text' => '<p>Surah pertama yang diturunkan kepada Nabi Muhammad saw. adalah Surah ....</p>',
                'correct_answer' => 'Al-Alaq',
                'score_weight' => 2,
                'material' => 'Sejarah Turunnya Al-Qur\'an',
                'indicator' => 'Siswa dapat menyebutkan nama surah yang pertama kali turun.',
                'cognitive_level' => 'L1',
                'difficulty_level' => 'mudah',
            ]),
            new ExamQuestion([
                'question_number' => 7,
                'question_type' => 'essay',
                'question_text' => '<p>Jelaskan perbedaan antara rukun shalat dan syarat sah shalat beserta masing-masing 2 contohnya!</p>',
                'correct_answer' => 'Rukun adalah amalan di dalam shalat (seperti takbiratul ihram, al-fatihah), sedangkan syarat sah adalah hal di luar shalat sebelum dimulai (suci dari hadas, menghadap kiblat).',
                'score_weight' => 5,
                'material' => 'Fikih Shalat',
                'indicator' => 'Siswa mampu menjelaskan perbedaan rukun dan syarat sah shalat.',
                'cognitive_level' => 'L3',
                'difficulty_level' => 'sukar',
            ]),
        ];

        $xml = '';
        $dummyMedia = [];
        $dummyNum = 100;
        $byType = collect($samples)->groupBy('question_type');
        foreach (self::SECTION_TITLES as $typeKey => $meta) {
            $list = $byType->get($typeKey);
            if (!$list) {
                continue;
            }
            $xml .= $this->buildSectionBlockXml($typeKey, $list, $meta, $dummyMedia, $dummyNum);
        }
        return $xml;
    }

    private function buildSectionBlockXml(string $typeKey, $questions, array $meta, array &$mediaFiles, int &$nextRelNum, bool $isArabicSubject = false): string
    {
        $xml = $this->buildSectionHeaderXml($meta['roman'], $meta['label'], $meta['tag'], $meta['desc']);

        if (in_array($typeKey, ['true_false', 'matching'], true)) {
            foreach ($questions as $qItem) {
                $qOpts = is_array($qItem->options) ? $qItem->options : (json_decode((string) $qItem->options, true) ?: []);
                if (!empty($qOpts['stimulus'])) {
                    foreach ($this->splitHtmlIntoParagraphFragments((string) $qOpts['stimulus']) as $sFrag) {
                        $xml .= '<w:p><w:pPr><w:spacing w:before="40" w:after="60"/></w:pPr>' . $this->htmlFragmentToWordRuns($sFrag) . '</w:p>';
                    }
                    break;
                }
            }
        }

        if ($typeKey === 'true_false') {
            $xml .= $this->buildTrueFalseTableXml($questions, $mediaFiles, $nextRelNum);
            foreach ($questions as $q) {
                $parts = [];
                if (!empty($q->material)) $parts[] = 'Materi: ' . $q->material;
                if (!empty($q->indicator)) $parts[] = 'Indikator: ' . $q->indicator;
                $lvl = $q->cognitive_level ?: 'L1';
                $diff = $q->difficulty_level ?: 'sedang';
                $wt = floatval($q->score_weight ?: 2);
                $parts[] = "Level: {$lvl} | Kesukaran: {$diff} | Bobot: {$wt}";
                $xml .= $this->buildMetadataLineXml("[No. {$q->question_number} | " . implode(' | ', $parts) . ']');
            }
            return $xml;
        }

        if ($typeKey === 'matching') {
            $singleQuestions = $questions->filter(function ($q) {
                $opts = is_array($q->options) ? $q->options : (json_decode((string) $q->options, true) ?: []);
                return ($opts['mode'] ?? 'single') !== 'matrix' && empty($opts['pairs']);
            })->values();
            $matrixQuestions = $questions->filter(function ($q) {
                $opts = is_array($q->options) ? $q->options : (json_decode((string) $q->options, true) ?: []);
                return ($opts['mode'] ?? '') === 'matrix' || !empty($opts['pairs']);
            })->values();

            if ($singleQuestions->isNotEmpty()) {
                $xml .= $this->buildMatchingTableXml($singleQuestions, $mediaFiles, $nextRelNum);
            }
            foreach ($matrixQuestions as $mq) {
                $xml .= $this->buildMatrixMatchingBlockXml($mq, $mediaFiles, $nextRelNum);
            }
            foreach ($questions as $q) {
                $parts = [];
                if (!empty($q->material)) $parts[] = 'Materi: ' . $q->material;
                if (!empty($q->indicator)) $parts[] = 'Indikator: ' . $q->indicator;
                $lvl = $q->cognitive_level ?: 'L2';
                $diff = $q->difficulty_level ?: 'sedang';
                $wt = floatval($q->score_weight ?: 3);
                $parts[] = "Level: {$lvl} | Kesukaran: {$diff} | Bobot: {$wt}";
                $xml .= $this->buildMetadataLineXml("[No. {$q->question_number} | " . implode(' | ', $parts) . ']');
            }
            return $xml;
        }

        foreach ($questions as $q) {
            $xml .= $this->buildQuestionBlockXml($q, $mediaFiles, $nextRelNum, $isArabicSubject);
        }

        return $xml;
    }

    private function buildBorderedWordTableXml(array $colWidths, array $headerTitles, array $rowsXml): string
    {
        $tblPr = '<w:tblPr><w:tblW w:w="' . array_sum($colWidths) . '" w:type="dxa"/>'
            . '<w:tblBorders>'
            . '<w:top w:val="single" w:sz="6" w:space="0" w:color="334155"/>'
            . '<w:left w:val="single" w:sz="6" w:space="0" w:color="334155"/>'
            . '<w:bottom w:val="single" w:sz="6" w:space="0" w:color="334155"/>'
            . '<w:right w:val="single" w:sz="6" w:space="0" w:color="334155"/>'
            . '<w:insideH w:val="single" w:sz="4" w:space="0" w:color="94A3B8"/>'
            . '<w:insideV w:val="single" w:sz="4" w:space="0" w:color="94A3B8"/>'
            . '</w:tblBorders>'
            . '<w:tblCellMar><w:top w:w="70" w:type="dxa"/><w:left w:w="100" w:type="dxa"/><w:bottom w:w="70" w:type="dxa"/><w:right w:w="100" w:type="dxa"/></w:tblCellMar>'
            . '</w:tblPr>';

        $grid = '<w:tblGrid>';
        foreach ($colWidths as $w) {
            $grid .= '<w:gridCol w:w="' . $w . '"/>';
        }
        $grid .= '</w:tblGrid>';

        $headerRow = '<w:tr><w:trPr><w:tblHeader/></w:trPr>';
        foreach ($headerTitles as $idx => $title) {
            $w = $colWidths[$idx] ?? 1000;
            $jc = in_array(strtoupper($title), ['NO', 'B', 'S', 'JAWABAN', 'BENAR', 'SALAH'], true) ? 'center' : 'left';
            $headerRow .= '<w:tc><w:tcPr><w:tcW w:w="' . $w . '" w:type="dxa"/><w:shd w:val="clear" w:color="auto" w:fill="E2E8F0"/></w:tcPr>'
                . '<w:p><w:pPr><w:jc w:val="' . $jc . '"/><w:spacing w:before="20" w:after="20"/></w:pPr>'
                . '<w:r><w:rPr><w:b/><w:sz w:val="20"/><w:color w:val="0F172A"/></w:rPr>'
                . '<w:t xml:space="preserve">' . $this->xmlEsc($title) . '</w:t></w:r></w:p></w:tc>';
        }
        $headerRow .= '</w:tr>';

        return '<w:tbl>' . $tblPr . $grid . $headerRow . implode('', $rowsXml) . '</w:tbl>'
            . '<w:p><w:pPr><w:spacing w:after="60"/></w:pPr></w:p>';
    }

    private function buildTrueFalseTableXml($questions, array &$mediaFiles, int &$nextRelNum): string
    {
        $colWidths = [800, 7480, 900, 900];
        $rowsXml = [];

        foreach ($questions as $q) {
            $ans = strtoupper(trim((string) ($q->correct_answer ?? 'B')));
            $isB = str_starts_with($ans, 'B');
            $isS = str_starts_with($ans, 'S');
            $pFrags = $this->splitHtmlIntoParagraphFragments($q->question_text ?: 'Pernyataan...');
            $stmtXml = '';
            foreach ($pFrags as $pf) {
                $stmtXml .= '<w:p><w:pPr><w:spacing w:before="20" w:after="20"/></w:pPr>' . $this->htmlFragmentToWordRuns($pf) . '</w:p>';
            }
            if (!empty($q->question_image)) {
                $imgXml = $this->tryBuildQuestionImageXml($q->question_image, $mediaFiles, $nextRelNum);
                if ($imgXml !== '') $stmtXml .= $imgXml;
            }

            $rowsXml[] = '<w:tr>'
                . '<w:tc><w:tcPr><w:tcW w:w="' . $colWidths[0] . '" w:type="dxa"/></w:tcPr><w:p><w:pPr><w:jc w:val="center"/></w:pPr><w:r><w:rPr><w:b/><w:sz w:val="22"/></w:rPr><w:t>' . $this->xmlEsc($q->question_number . '.') . '</w:t></w:r></w:p></w:tc>'
                . '<w:tc><w:tcPr><w:tcW w:w="' . $colWidths[1] . '" w:type="dxa"/></w:tcPr>' . $stmtXml . '</w:tc>'
                . '<w:tc><w:tcPr><w:tcW w:w="' . $colWidths[2] . '" w:type="dxa"/><w:vAlign w:val="center"/></w:tcPr><w:p><w:pPr><w:jc w:val="center"/></w:pPr><w:r><w:rPr><w:b/><w:sz w:val="22"/></w:rPr><w:t>' . ($isB ? '✓' : '') . '</w:t></w:r></w:p></w:tc>'
                . '<w:tc><w:tcPr><w:tcW w:w="' . $colWidths[3] . '" w:type="dxa"/><w:vAlign w:val="center"/></w:tcPr><w:p><w:pPr><w:jc w:val="center"/></w:pPr><w:r><w:rPr><w:b/><w:sz w:val="22"/></w:rPr><w:t>' . ($isS ? '✓' : '') . '</w:t></w:r></w:p></w:tc>'
                . '</w:tr>';
        }

        return $this->buildBorderedWordTableXml($colWidths, ['No', 'Pernyataan', 'B', 'S'], $rowsXml);
    }

    private function buildMatchingTableXml($questions, array &$mediaFiles, int &$nextRelNum): string
    {
        $colWidths = [800, 4100, 1180, 4000];
        $rowsXml = [];
        $idx = 0;

        foreach ($questions as $q) {
            $opts = is_array($q->options) ? $q->options : (json_decode((string) $q->options, true) ?: []);
            $rightText = trim((string) ($opts['right_text'] ?? ''));
            $ansKey = strtoupper(trim((string) ($q->correct_answer ?: ($opts['key'] ?? chr(65 + $idx)))));
            $rightLetter = strtoupper(trim((string) ($opts['key'] ?? $ansKey ?: chr(65 + $idx))));

            $pFrags = $this->splitHtmlIntoParagraphFragments($q->question_text ?: 'Pernyataan...');
            $leftXml = '';
            foreach ($pFrags as $pf) {
                $leftXml .= '<w:p><w:pPr><w:spacing w:before="20" w:after="20"/></w:pPr>' . $this->htmlFragmentToWordRuns($pf) . '</w:p>';
            }
            if (!empty($q->question_image)) {
                $imgXml = $this->tryBuildQuestionImageXml($q->question_image, $mediaFiles, $nextRelNum);
                if ($imgXml !== '') $leftXml .= $imgXml;
            }

            $rightRuns = $rightText !== ''
                ? '<w:r><w:rPr><w:b/><w:sz w:val="22"/></w:rPr><w:t xml:space="preserve">' . $this->xmlEsc("{$rightLetter}. ") . '</w:t></w:r>' . $this->htmlFragmentToWordRuns(e($rightText))
                : '<w:r><w:t></w:t></w:r>';

            $rowsXml[] = '<w:tr>'
                . '<w:tc><w:tcPr><w:tcW w:w="' . $colWidths[0] . '" w:type="dxa"/></w:tcPr><w:p><w:pPr><w:jc w:val="center"/></w:pPr><w:r><w:rPr><w:b/><w:sz w:val="22"/></w:rPr><w:t>' . $this->xmlEsc($q->question_number . '.') . '</w:t></w:r></w:p></w:tc>'
                . '<w:tc><w:tcPr><w:tcW w:w="' . $colWidths[1] . '" w:type="dxa"/></w:tcPr>' . $leftXml . '</w:tc>'
                . '<w:tc><w:tcPr><w:tcW w:w="' . $colWidths[2] . '" w:type="dxa"/><w:vAlign w:val="center"/></w:tcPr><w:p><w:pPr><w:jc w:val="center"/></w:pPr><w:r><w:rPr><w:b/><w:sz w:val="22"/><w:color w:val="059669"/></w:rPr><w:t>' . $this->xmlEsc($ansKey) . '</w:t></w:r></w:p></w:tc>'
                . '<w:tc><w:tcPr><w:tcW w:w="' . $colWidths[3] . '" w:type="dxa"/></w:tcPr><w:p><w:pPr><w:spacing w:before="20" w:after="20"/></w:pPr>' . $rightRuns . '</w:p></w:tc>'
                . '</w:tr>';
            $idx++;
        }

        return $this->buildBorderedWordTableXml($colWidths, ['No', 'Kolom A (Pernyataan)', 'Jawaban', 'Kolom B (Pilihan Pasangan)'], $rowsXml);
    }

    private function buildMatrixMatchingBlockXml($q, array &$mediaFiles, int &$nextRelNum): string
    {
        $opts = is_array($q->options) ? $q->options : (json_decode((string) $q->options, true) ?: []);
        $pairs = $opts['pairs'] ?? [];
        $paragraphs = $this->splitHtmlIntoParagraphFragments($q->question_text ?: 'Pasangkan pernyataan berikut dengan tepat!');
        $xml = '';
        foreach ($paragraphs as $idx => $frag) {
            $prefix = $idx === 0
                ? '<w:r><w:rPr><w:b/><w:sz w:val="22"/></w:rPr><w:t xml:space="preserve">' . $this->xmlEsc($q->question_number . '. ') . '</w:t></w:r>'
                : '';
            $xml .= '<w:p><w:pPr><w:spacing w:before="80" w:after="40"/></w:pPr>' . $prefix . $this->htmlFragmentToWordRuns($frag) . '</w:p>';
        }
        if (!empty($q->question_image)) {
            $imgXml = $this->tryBuildQuestionImageXml($q->question_image, $mediaFiles, $nextRelNum);
            if ($imgXml !== '') $xml .= $imgXml;
        }
        if (!empty($pairs)) {
            $colWidths = [800, 4100, 1180, 4000];
            $rowsXml = [];
            foreach ($pairs as $pIdx => $pair) {
                $letter = chr(65 + $pIdx);
                $ansKey = strtoupper(trim((string) ($pair['key'] ?? $letter)));
                $rightText = trim((string) ($pair['right'] ?? ''));
                $rowsXml[] = '<w:tr>'
                    . '<w:tc><w:tcPr><w:tcW w:w="' . $colWidths[0] . '" w:type="dxa"/></w:tcPr><w:p><w:pPr><w:jc w:val="center"/></w:pPr><w:r><w:rPr><w:b/><w:sz w:val="22"/></w:rPr><w:t>' . $this->xmlEsc(($pIdx + 1) . '.') . '</w:t></w:r></w:p></w:tc>'
                    . '<w:tc><w:tcPr><w:tcW w:w="' . $colWidths[1] . '" w:type="dxa"/></w:tcPr><w:p><w:pPr><w:spacing w:before="20" w:after="20"/></w:pPr>' . $this->htmlFragmentToWordRuns(e((string) ($pair['left'] ?? ''))) . '</w:p></w:tc>'
                    . '<w:tc><w:tcPr><w:tcW w:w="' . $colWidths[2] . '" w:type="dxa"/><w:vAlign w:val="center"/></w:tcPr><w:p><w:pPr><w:jc w:val="center"/></w:pPr><w:r><w:rPr><w:b/><w:sz w:val="22"/><w:color w:val="059669"/></w:rPr><w:t>' . $this->xmlEsc($ansKey) . '</w:t></w:r></w:p></w:tc>'
                    . '<w:tc><w:tcPr><w:tcW w:w="' . $colWidths[3] . '" w:type="dxa"/></w:tcPr><w:p><w:pPr><w:spacing w:before="20" w:after="20"/></w:pPr><w:r><w:rPr><w:b/><w:sz w:val="22"/></w:rPr><w:t xml:space="preserve">' . $this->xmlEsc("{$letter}. ") . '</w:t></w:r>' . $this->htmlFragmentToWordRuns(e($rightText)) . '</w:p></w:tc>'
                    . '</w:tr>';
            }
            $xml .= $this->buildBorderedWordTableXml($colWidths, ['No', 'Kolom A (Pernyataan)', 'Jawaban', 'Kolom B (Istilah / Pilihan)'], $rowsXml);
        }
        return $xml;
    }

    private function tryBuildQuestionImageXml(string $questionImage, array &$mediaFiles, int &$nextRelNum, int $maxW = 360, bool $isRtl = false, ?int $customHeightPx = null): string
    {
        $relPath = ltrim(preg_replace('/^(\/?storage\/)+/', '', $questionImage), '/');
        $fullImgPath = storage_path('app/public/' . $relPath);
        if (!is_file($fullImgPath)) {
            $altPath = storage_path('app/public/exam-questions/' . basename($relPath));
            if (is_file($altPath)) {
                $fullImgPath = $altPath;
            }
        }
        if (!is_file($fullImgPath)) {
            return '';
        }
        $ext = strtolower(pathinfo($fullImgPath, PATHINFO_EXTENSION)) ?: 'png';
        if (!in_array($ext, self::ALLOWED_IMAGE_EXTS, true)) {
            return '';
        }
        $imgInfo = @getimagesize($fullImgPath);
        $pxW = max(1, intval($imgInfo[0] ?? 400));
        $pxH = max(1, intval($imgInfo[1] ?? 240));
        $scale = $pxW > $maxW ? ($maxW / $pxW) : 1.0;
        if ($customHeightPx !== null && $customHeightPx > 0) {
            $hScale = $customHeightPx / $pxH;
            $scale = min($hScale, $maxW / $pxW);
        }
        $emuW = intval(round($pxW * $scale * 9525));
        $emuH = intval(round($pxH * $scale * 9525));
        $rId = 'rId' . ($nextRelNum++);
        $zipName = 'word/media/img_' . count($mediaFiles) . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
        $mediaFiles[] = [
            'relId' => $rId,
            'zipPath' => $zipName,
            'srcPath' => $fullImgPath,
            'ext' => $ext === 'jpeg' ? 'jpg' : $ext,
        ];
        return $this->buildInlineImageParagraphXml($rId, $emuW, $emuH, $nextRelNum, $isRtl);
    }

    private function buildQuestionBlockXml(ExamQuestion $q, array &$mediaFiles, int &$nextRelNum, bool $isArabicSubject = false): string
    {
        $xml = '';
        $num = $q->question_number;
        $rawHtml = $q->question_text ?: 'Teks soal belum diisi.';
        $imgPos = in_array($q->image_position ?? 'below', ['below', 'right', 'left', 'above'], true)
            ? ($q->image_position ?? 'below')
            : 'below';
        $isRtlStem = $isArabicSubject && self::isArabicRtlStem($rawHtml);
        $bidiXml = $isRtlStem ? '<w:bidi/>' : '';

        $paragraphs = $this->splitHtmlIntoParagraphFragments($rawHtml);
        $textParasXml = '';
        foreach ($paragraphs as $pIdx => $pFrag) {
            $prefixRun = $pIdx === 0
                ? '<w:r><w:rPr><w:b/><w:sz w:val="22"/></w:rPr><w:t xml:space="preserve">' . $this->xmlEsc("{$num}. ") . '</w:t></w:r>'
                : '';
            $runsXml = $this->htmlFragmentToWordRuns($pFrag);
            $indent = in_array($imgPos, ['right', 'left'], true)
                ? ($pIdx > 0 ? '<w:ind w:left="280"/>' : '<w:ind w:left="280" w:hanging="280"/>')
                : ($pIdx > 0 ? '<w:ind w:left="360"/>' : '<w:ind w:left="360" w:hanging="360"/>');
            $textParasXml .= '<w:p><w:pPr>' . $bidiXml . '<w:spacing w:before="80" w:after="40"/>' . $indent . '</w:pPr>' . $prefixRun . $runsXml . '</w:p>';
        }

        $customImgH = !empty($q->image_height) ? max(25, min(300, intval($q->image_height))) : null;
        $imgXml = !empty($q->question_image)
            ? $this->tryBuildQuestionImageXml($q->question_image, $mediaFiles, $nextRelNum, in_array($imgPos, ['right', 'left'], true) ? 180 : 450, $isRtlStem, $customImgH)
            : '';

        if ($imgXml !== '' && $imgPos === 'above') {
            $xml .= $imgXml . $textParasXml;
        } elseif ($imgXml !== '' && in_array($imgPos, ['right', 'left'], true)) {
            $textCell = '<w:tc><w:tcPr><w:tcW w:w="6200" w:type="dxa"/><w:vAlign w:val="bottom"/></w:tcPr>' . $textParasXml . '</w:tc>';
            $imgCell = '<w:tc><w:tcPr><w:tcW w:w="2800" w:type="dxa"/><w:vAlign w:val="bottom"/></w:tcPr>' . $imgXml . '</w:tc>';
            $xml .= '<w:tbl><w:tblPr><w:tblW w:w="9000" w:type="dxa"/><w:tblBorders>'
                . '<w:top w:val="none"/><w:left w:val="none"/><w:bottom w:val="none"/><w:right w:val="none"/><w:insideH w:val="none"/><w:insideV w:val="none"/>'
                . '</w:tblBorders></w:tblPr><w:tr>'
                . ($imgPos === 'left' ? ($imgCell . $textCell) : ($textCell . $imgCell))
                . '</w:tr></w:tbl>';
        } else {
            $xml .= $textParasXml . $imgXml;
        }

        // Options for PG & PG Kompleks
        $opts = is_array($q->options) ? $q->options : (json_decode((string) $q->options, true) ?: []);
        $isRtlOpts = $isArabicSubject && self::isArabicRtlOptions($opts);
        $optBidiXml = $isRtlOpts ? '<w:bidi/>' : '';
        $hijaiyahOptMap = ['A' => 'أ', 'B' => 'ب', 'C' => 'ج', 'D' => 'د', 'E' => 'هـ'];
        if (in_array($q->question_type, ['pg', 'pg_complex'], true)) {
            foreach (['A', 'B', 'C', 'D', 'E'] as $letter) {
                if (!isset($opts[$letter]) || ($letter === 'E' && trim((string) $opts[$letter]) === '')) {
                    continue;
                }
                $displayLetter = $isRtlOpts ? ($hijaiyahOptMap[$letter] ?? $letter) : $letter;
                $optRuns = $this->htmlFragmentToWordRuns(e((string) $opts[$letter]));
                $xml .= '<w:p><w:pPr>' . $optBidiXml . '<w:spacing w:before="10" w:after="20"/><w:ind w:left="540" w:hanging="240"/></w:pPr>'
                    . '<w:r><w:rPr><w:b/><w:sz w:val="22"/></w:rPr><w:t xml:space="preserve">' . $this->xmlEsc("{$displayLetter}. ") . '</w:t></w:r>'
                    . $optRuns
                    . '</w:p>';
            }
        } elseif ($q->question_type === 'matching' && !empty($opts['right_text'])) {
            $xml .= $this->buildMetadataLineXml('[Pasangan: ' . $opts['right_text'] . ']');
        }

        // Key & Kisi-kisi metadata (preserving round-trip fidelity cleanly)
        $metaParts = [];
        if (!empty($q->correct_answer)) {
            $metaParts[] = '[Kunci: ' . $q->correct_answer . ']';
        }
        $lvl = $q->cognitive_level ?: 'L1';
        $diff = $q->difficulty_level ?: 'sedang';
        $wt = floatval($q->score_weight ?: (self::DEFAULT_WEIGHTS[$q->question_type] ?? 1));
        $metaParts[] = "[Level: {$lvl} | Kesukaran: {$diff} | Bobot: {$wt}]";

        $xml .= $this->buildMetadataLineXml(implode(' ', $metaParts));

        if (!empty($q->material)) {
            $xml .= $this->buildMetadataLineXml('[Materi: ' . $q->material . ']');
        }
        if (!empty($q->indicator)) {
            $xml .= $this->buildMetadataLineXml('[Indikator: ' . $q->indicator . ']');
        }

        return $xml;
    }

    private function buildMetadataLineXml(string $text): string
    {
        return '<w:p><w:pPr><w:spacing w:before="10" w:after="30"/><w:ind w:left="360"/></w:pPr>'
            . '<w:r><w:rPr><w:sz w:val="18"/><w:color w:val="64748B"/></w:rPr>'
            . '<w:t xml:space="preserve">' . $this->xmlEsc($text) . '</w:t></w:r></w:p>';
    }

    private function buildInlineImageParagraphXml(string $rId, int $emuW, int $emuH, int $docPrId, bool $isRtl = false): string
    {
        $bidiXml = $isRtl ? '<w:bidi/>' : '';
        return '<w:p><w:pPr>' . $bidiXml . '<w:spacing w:before="40" w:after="60"/><w:ind w:left="360"/></w:pPr>'
            . '<w:r><w:drawing><wp:inline distT="0" distB="0" distL="0" distR="0">'
            . '<wp:extent cx="' . $emuW . '" cy="' . $emuH . '"/>'
            . '<wp:docPr id="' . $docPrId . '" name="Image' . $docPrId . '"/>'
            . '<a:graphic><a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture">'
            . '<pic:pic><pic:nvPicPr><pic:cNvPr id="' . $docPrId . '" name="Image' . $docPrId . '"/><pic:cNvPicPr/></pic:nvPicPr>'
            . '<pic:blipFill><a:blip r:embed="' . $rId . '"/><a:stretch><a:fillRect/></a:stretch></pic:blipFill>'
            . '<pic:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="' . $emuW . '" cy="' . $emuH . '"/></a:xfrm>'
            . '<a:prstGeom prst="rect"><a:avLst/></a:prstGeom></pic:spPr>'
            . '</pic:pic></a:graphicData></a:graphic>'
            . '</wp:inline></w:drawing></w:r></w:p>';
    }

    /**
     * Detect whether a question stem is primarily Arabic RTL (vs Indonesian/Latin instruction).
     */
    public static function isArabicRtlStem(?string $html): bool
    {
        $plain = html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $plain = trim((string) preg_replace('/\s+/u', ' ', $plain));
        if ($plain === '') {
            return false;
        }
        if (preg_match('/^(?:Arti\s*\/?\s*Makna|Respon\s*\/?\s*Jawaban|Terjemah(?:kan)?|Artinya|Maknanya|Jelaskan|Sebutkan|Tuliskan|Buatlah|Ubah(?:lah)?|Lengkapilah|Isilah|Perhatikan|Kalimat\s+yang|Kata\s+yang|Makna\s+kata)\b/iu', $plain)) {
            return false;
        }
        $arabicCount = preg_match_all('/\p{Arabic}/u', $plain);
        if (!$arabicCount) {
            return false;
        }
        $latinCount = preg_match_all('/\p{Latin}/u', $plain);
        $startsArabic = (bool) preg_match('/^[\s\p{P}\p{S}\d]*\p{Arabic}/u', $plain);
        if (!$startsArabic) {
            return false;
        }
        return !($latinCount >= 8 && $latinCount >= ($arabicCount * 0.45));
    }

    /**
     * Detect whether PG/PGK options are primarily written in Arabic script.
     */
    public static function isArabicRtlOptions(mixed $options): bool
    {
        $opts = is_array($options) ? $options : (json_decode((string) $options, true) ?: []);
        $combined = '';
        foreach (['A', 'B', 'C', 'D', 'E'] as $k) {
            if (!empty($opts[$k])) {
                $combined .= ' ' . strip_tags((string) $opts[$k]);
            }
        }
        $combined = trim($combined);
        if ($combined === '') {
            return false;
        }
        $arabicCount = preg_match_all('/\p{Arabic}/u', $combined);
        if (!$arabicCount) {
            return false;
        }
        $latinCount = preg_match_all('/\p{Latin}/u', $combined);
        return $arabicCount > $latinCount;
    }

    private function splitHtmlIntoParagraphFragments(string $html): array
    {
        // Convert <p> and <div> blocks to delimited chunks while keeping inline tags
        $clean = str_replace(["\r\n", "\r"], "\n", $html);
        if (!str_contains($clean, '<')) {
            return array_values(array_filter(array_map('trim', explode("\n", e($clean))), fn($l) => $l !== '')) ?: [''];
        }
        $clean = preg_replace('/<\/(?:p|div)>/i', "\n", $clean);
        $clean = preg_replace('/<(?:p|div)[^>]*>/i', '', $clean);
        $clean = preg_replace('/<br\s*\/?>/i', "\n", $clean);
        $parts = array_values(array_filter(array_map('trim', explode("\n", $clean)), fn($p) => $p !== ''));
        return !empty($parts) ? $parts : [''];
    }

    private function htmlFragmentToWordRuns(string $fragment): string
    {
        $decoded = html_entity_decode($fragment, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        // Parse safe inline HTML tokens
        $tokens = preg_split('/(<\/?(?:b|strong|i|em|u|sup|sub)>)/i', $fragment, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
        if (!$tokens) {
            return $this->textToWordRuns($decoded);
        }

        $bold = false;
        $italic = false;
        $underline = false;
        $sup = false;
        $sub = false;
        $out = '';

        foreach ($tokens as $tok) {
            $lower = strtolower($tok);
            if ($lower === '<b>' || $lower === '<strong>') {
                $bold = true;
                continue;
            }
            if ($lower === '</b>' || $lower === '</strong>') {
                $bold = false;
                continue;
            }
            if ($lower === '<i>' || $lower === '<em>') {
                $italic = true;
                continue;
            }
            if ($lower === '</i>' || $lower === '</em>') {
                $italic = false;
                continue;
            }
            if ($lower === '<u>') {
                $underline = true;
                continue;
            }
            if ($lower === '</u>') {
                $underline = false;
                continue;
            }
            if ($lower === '<sup>') {
                $sup = true;
                continue;
            }
            if ($lower === '</sup>') {
                $sup = false;
                continue;
            }
            if ($lower === '<sub>') {
                $sub = true;
                continue;
            }
            if ($lower === '</sub>') {
                $sub = false;
                continue;
            }

            $plain = html_entity_decode(strip_tags($tok), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if ($plain === '') {
                continue;
            }
            $out .= $this->textToWordRuns($plain, $bold, $italic, $underline, $sup, $sub);
        }

        return $out ?: '<w:r><w:t></w:t></w:r>';
    }

    private function textToWordRuns(string $text, bool $bold = false, bool $italic = false, bool $underline = false, bool $sup = false, bool $sub = false): string
    {
        // Segment Arabic script runs vs Latin runs so Word renders RTL/Arabic cleanly
        $segments = preg_split('/([\x{0600}-\x{06FF}\x{0750}-\x{077F}\x{08A0}-\x{08FF}\s]+(?=\p{Arabic})|\p{Arabic}[\x{0600}-\x{06FF}\x{0750}-\x{077F}\x{08A0}-\x{08FF}\s،؛؟\-–]+)/u', $text, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
        if (!$segments) {
            $segments = [$text];
        }

        $xml = '';
        foreach ($segments as $seg) {
            $isArabic = (bool) preg_match('/\p{Arabic}/u', $seg);
            $rPr = '<w:rPr><w:sz w:val="22"/>';
            if ($bold) $rPr .= '<w:b/>';
            if ($italic) $rPr .= '<w:i/>';
            if ($underline) $rPr .= '<w:u w:val="single"/>';
            if ($sup) $rPr .= '<w:vertAlign w:val="superscript"/>';
            elseif ($sub) $rPr .= '<w:vertAlign w:val="subscript"/>';
            if ($isArabic) $rPr .= '<w:rtl/><w:rFonts w:cs="Traditional Arabic" w:ascii="Times New Roman"/>';
            $rPr .= '</w:rPr>';

            $xml .= '<w:r>' . $rPr . '<w:t xml:space="preserve">' . $this->xmlEsc($seg) . '</w:t></w:r>';
        }
        return $xml;
    }

    private function xmlEsc(string $str): string
    {
        return htmlspecialchars($str, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function buildContentTypesXml(array $mediaFiles): string
    {
        $extDefaults = [
            'rels' => 'application/vnd.openxmlformats-package.relationships+xml',
            'xml' => 'application/xml',
            'png' => 'image/png',
            'jpg' => 'image/jpeg',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
        ];
        $defaultsXml = '';
        foreach ($extDefaults as $ext => $mime) {
            $defaultsXml .= '<Default Extension="' . $ext . '" ContentType="' . $mime . '"/>';
        }
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . $defaultsXml
            . '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            . '<Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/>'
            . '</Types>';
    }

    private function buildRootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            . '</Relationships>';
    }

    private function buildDocumentRelsXml(array $mediaFiles): string
    {
        $rels = '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
        foreach ($mediaFiles as $m) {
            $target = str_replace('word/', '', $m['zipPath']);
            $rels .= '<Relationship Id="' . $m['relId'] . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="' . $this->xmlEsc($target) . '"/>';
        }
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . $rels
            . '</Relationships>';
    }

    private function buildStylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            . '<w:docDefaults><w:rPrDefault><w:rPr>'
            . '<w:rFonts w:ascii="Times New Roman" w:hAnsi="Times New Roman" w:cs="Traditional Arabic"/>'
            . '<w:sz w:val="22"/><w:szCs w:val="24"/>'
            . '</w:rPr></w:rPrDefault></w:docDefaults>'
            . '<w:style w:type="paragraph" w:default="1" w:styleId="Normal"><w:name w:val="Normal"/></w:style>'
            . '</w:styles>';
    }

    // -------------------------------------------------------------------------
    // DOCX XML Extraction Helpers
    // -------------------------------------------------------------------------

    private function parseRelsMap(ZipArchive $zip): array
    {
        $map = [];
        $relsXml = $zip->getFromName('word/_rels/document.xml.rels');
        if ($relsXml === false) {
            return $map;
        }
        $dom = new \DOMDocument();
        $prev = libxml_use_internal_errors(true);
        if ($dom->loadXML($relsXml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
            foreach ($dom->getElementsByTagName('Relationship') as $rel) {
                $id = $rel->getAttribute('Id');
                $target = $rel->getAttribute('Target');
                if ($id && $target) {
                    $cleanTarget = ltrim($target, '/');
                    if (str_starts_with($cleanTarget, './')) {
                        $cleanTarget = substr($cleanTarget, 2);
                    }
                    $map[$id] = str_starts_with($cleanTarget, 'word/') ? $cleanTarget : ('word/' . $cleanTarget);
                }
            }
        }
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        return $map;
    }

    private function parseNumberingDefs(ZipArchive $zip): array
    {
        $defs = ['abstract' => [], 'numToAbstract' => []];
        $numXml = $zip->getFromName('word/numbering.xml');
        if ($numXml === false) {
            return $defs;
        }
        $dom = new \DOMDocument();
        $prev = libxml_use_internal_errors(true);
        if (!$dom->loadXML($numXml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
            libxml_clear_errors();
            libxml_use_internal_errors($prev);
            return $defs;
        }
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $xp = new \DOMXPath($dom);
        $xp->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');

        foreach ($xp->query('//w:abstractNum') as $abs) {
            $absId = $abs->getAttribute('w:abstractNumId');
            foreach ($xp->query('./w:lvl', $abs) as $lvl) {
                $ilvl = $lvl->getAttribute('w:ilvl') ?: '0';
                $fmtNode = $xp->query('./w:numFmt', $lvl)->item(0);
                $startNode = $xp->query('./w:start', $lvl)->item(0);
                $fmt = $fmtNode ? $fmtNode->getAttribute('w:val') : 'decimal';
                $start = $startNode ? intval($startNode->getAttribute('w:val')) : 1;
                $defs['abstract'][$absId][$ilvl] = ['fmt' => $fmt, 'start' => $start];
            }
        }

        foreach ($xp->query('//w:num') as $num) {
            $numId = $num->getAttribute('w:numId');
            $absRef = $xp->query('./w:abstractNumId', $num)->item(0);
            if ($numId && $absRef) {
                $defs['numToAbstract'][$numId] = $absRef->getAttribute('w:val');
            }
        }

        return $defs;
    }

    private function resolveParagraphNumberPrefix(\DOMXPath $xp, \DOMNode $pNode, array $defs, array &$counters): string
    {
        $numIdNode = $xp->query('./w:pPr/w:numPr/w:numId', $pNode)->item(0);
        if (!$numIdNode) {
            return '';
        }
        $numId = $numIdNode->getAttribute('w:val');
        if (!$numId || $numId === '0') {
            return '';
        }
        $ilvlNode = $xp->query('./w:pPr/w:numPr/w:ilvl', $pNode)->item(0);
        $ilvl = $ilvlNode ? ($ilvlNode->getAttribute('w:val') ?: '0') : '0';

        $absId = $defs['numToAbstract'][$numId] ?? null;
        $lvlInfo = $absId ? ($defs['abstract'][$absId][$ilvl] ?? ['fmt' => 'decimal', 'start' => 1]) : ['fmt' => ($ilvl === '0' ? 'decimal' : 'upperLetter'), 'start' => 1];

        $fmt = $lvlInfo['fmt'];
        if ($fmt === 'bullet' || $fmt === 'none') {
            return '';
        }

        if (!isset($counters[$numId][$ilvl])) {
            $counters[$numId][$ilvl] = $lvlInfo['start'] ?? 1;
        } else {
            $counters[$numId][$ilvl]++;
        }
        // Reset deeper levels
        foreach (array_keys($counters[$numId]) as $k) {
            if (intval($k) > intval($ilvl)) {
                unset($counters[$numId][$k]);
            }
        }

        $val = $counters[$numId][$ilvl];
        if (in_array($fmt, ['upperLetter', 'lowerLetter', 'arabicAbjad', 'arabicAlpha', 'arabic1', 'arabic2'], true)) {
            $letter = chr(64 + max(1, min(26, $val)));
            return "{$letter}.";
        }
        if ($fmt === 'upperRoman') {
            $romans = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI', 7 => 'VII'];
            return ($romans[$val] ?? $val) . '.';
        }

        return "{$val}.";
    }

    private function extractSingleParagraphBlock(
        \DOMXPath $xpath,
        \DOMNode $pNode,
        ZipArchive $zip,
        array $relsMap,
        array $numberingDefs,
        array &$numCounters,
        array &$extractedImagesCache
    ): array {
        $autoPrefix = $this->resolveParagraphNumberPrefix($xpath, $pNode, $numberingDefs, $numCounters);
        $parsed = $this->extractParagraphContent($xpath, $pNode, $zip, $relsMap, $extractedImagesCache);

        $plainText = $autoPrefix !== '' ? ($autoPrefix . ' ' . $parsed['text']) : $parsed['text'];
        $htmlText = $autoPrefix !== '' ? (e($autoPrefix) . ' ' . $parsed['html']) : $parsed['html'];

        return [
            'kind' => 'paragraph',
            'text' => trim($plainText),
            'html' => trim($htmlText),
            'image' => $parsed['image'],
            'extra_images' => $parsed['extra_images'] ?? [],
            'image_position' => $parsed['image_position'] ?? null,
        ];
    }

    private function extractTableBlocks(
        \DOMXPath $xpath,
        \DOMNode $tblNode,
        ZipArchive $zip,
        array $relsMap,
        array $numberingDefs,
        array &$numCounters,
        array &$extractedImagesCache
    ): array {
        $rawRows = [];
        $trNodes = $xpath->query('./w:tr', $tblNode);
        foreach ($trNodes as $trNode) {
            $rowCells = [];
            $tcNodes = $xpath->query('./w:tc', $trNode);
            foreach ($tcNodes as $tcNode) {
                $cellTexts = [];
                $cellHtmls = [];
                $cellImgs = [];
                $pNodes = $xpath->query('.//w:p', $tcNode);
                foreach ($pNodes as $pNode) {
                    $b = $this->extractSingleParagraphBlock($xpath, $pNode, $zip, $relsMap, $numberingDefs, $numCounters, $extractedImagesCache);
                    if ($b['text'] !== '') {
                        $cellTexts[] = trim(preg_replace('/\x{00A0}/u', ' ', $b['text']));
                        $cellHtmls[] = $b['html'] !== '' ? '<p>' . $b['html'] . '</p>' : '';
                    }
                    foreach (array_merge([$b['image'] ?? null], $b['extra_images'] ?? []) as $cImg) {
                        if ($cImg) {
                            $cellImgs[] = $cImg;
                        }
                    }
                }
                $rowCells[] = [
                    'text' => trim(implode("\n", $cellTexts)),
                    'html' => trim(implode('', $cellHtmls)),
                    'image' => $cellImgs[0] ?? null,
                    'extra_images' => array_slice($cellImgs, 1),
                    'needs_image' => false,
                ];
            }
            if (!empty($rowCells)) {
                $rawRows[] = $rowCells;
            }
        }

        if (empty($rawRows)) {
            return [];
        }

        // Classify whether table is a structured Matching or True/False question table
        $tableMeta = $this->classifyStructuredTable($rawRows);
        if ($tableMeta !== null) {
            $items = $tableMeta['type'] === 'matching'
                ? $this->parseMatchingTableRows($rawRows, $tableMeta)
                : $this->parseTrueFalseTableRows($rawRows, $tableMeta);

            if (!empty($items)) {
                return [[
                    'kind' => 'structured_table',
                    'table_type' => $tableMeta['type'],
                    'items' => $items,
                    'raw_rows' => $rawRows,
                ]];
            }
        }

        // Check if this table is an Arabic vocabulary / fill-in / essay list table, or return table_rows so parseParagraphBlocks decides using active section context
        return [[
            'kind' => 'table_rows',
            'rows' => $rawRows,
        ]];
    }

    private function flattenTableRowsToParagraphs(array $rawRows): array
    {
        $flat = [];
        foreach ($rawRows as $r) {
            foreach ($r as $c) {
                if ($c['text'] === '' && !$c['image']) continue;
                $lines = explode("\n", $c['text']);
                foreach ($lines as $lIdx => $lText) {
                    $t = trim($lText);
                    if ($t === '' && ($lIdx > 0 || !$c['image'])) continue;
                    $flat[] = [
                        'kind' => 'paragraph',
                        'text' => $t,
                        'html' => $lIdx === 0 && $c['html'] !== '' ? $c['html'] : ($t !== '' ? e($t) : ''),
                        'image' => $lIdx === 0 ? $c['image'] : null,
                    ];
                }
            }
        }
        return $flat;
    }

    private function renderTableRowsToHtml(array $rawRows): string
    {
        $cleanRows = [];
        foreach ($rawRows as $row) {
            $nonEmpty = false;
            foreach ($row as $cell) {
                if (trim((string) ($cell['text'] ?? '')) !== '') {
                    $nonEmpty = true;
                    break;
                }
            }
            if ($nonEmpty) {
                $cleanRows[] = $row;
            }
        }
        if (empty($cleanRows)) {
            return '';
        }

        $renderCell = function (array $cell, string $tag): string {
            $rawHtml = trim((string) ($cell['html'] ?? ''));
            $rawText = trim((string) ($cell['text'] ?? ''));
            if ($rawHtml !== '') {
                // Keep inner inline formatting inside table cells cleanly without wrapping <p> padding bloat
                $inner = preg_replace('/^<p>(.*)<\/p>$/is', '$1', $rawHtml);
                $inner = str_replace(['</p><p>', '<p>', '</p>'], ['<br>', '', ''], (string) $inner);
            } else {
                $inner = nl2br(e($rawText));
            }
            return "<{$tag}>" . ($inner !== '' ? $inner : '&nbsp;') . "</{$tag}>";
        };

        $html = '<table>';
        if (count($cleanRows) >= 2) {
            $html .= '<thead><tr>';
            foreach ($cleanRows[0] as $c) {
                $html .= $renderCell($c, 'th');
            }
            $html .= '</tr></thead><tbody>';
            for ($i = 1; $i < count($cleanRows); $i++) {
                $html .= '<tr>';
                foreach ($cleanRows[$i] as $c) {
                    $html .= $renderCell($c, 'td');
                }
                $html .= '</tr>';
            }
            $html .= '</tbody>';
        } else {
            $html .= '<tbody><tr>';
            foreach ($cleanRows[0] as $c) {
                $html .= $renderCell($c, 'td');
            }
            $html .= '</tr></tbody>';
        }
        $html .= '</table>';

        return $html;
    }

    private function looksLikeArabicVocabularyTable(array $rawRows): bool
    {
        if (count($rawRows) < 2) {
            return false;
        }
        $firstJoined = preg_replace('/[\x{064B}-\x{065F}\x{0670}]/u', '', implode(' | ', array_map(fn($c) => trim((string) ($c['text'] ?? '')), $rawRows[0])));
        if (preg_match('/المعنى|الكليمة|الكلمة|الرقم|الجواب|التحيات|المفردات|مفردات|الترجمة|ترجمة|kosakata|terjemahan/iu', (string) $firstJoined)) {
            return true;
        }
        foreach ($rawRows as $row) {
            foreach ($row as $cell) {
                if (preg_match('/^[…\.ـ_\-\s]{2,}$/u', trim((string) ($cell['text'] ?? '')))) {
                    return true;
                }
            }
        }
        return false;
    }

    private function isVocabularyTableHeaderRow(array $row): bool
    {
        $nonEmpty = [];
        foreach ($row as $c) {
            $t = trim((string) ($c['text'] ?? ''));
            if ($t !== '') $nonEmpty[] = $t;
        }
        if (empty($nonEmpty)) {
            return true;
        }
        $joined = preg_replace('/[\x{064B}-\x{065F}\x{0670}]/u', '', implode(' ', $nonEmpty));
        if (preg_match('/\[(?:PG|PGK|ISIAN|URAIAN|ESSAY|BENAR|MENJODOHKAN)/iu', (string) $joined)) {
            return true;
        }
        $headerHits = 0;
        foreach ($nonEmpty as $cellTxt) {
            $plainCell = trim((string) preg_replace('/[\x{064B}-\x{065F}\x{0670}]/u', '', $cellTxt));
            if (preg_match('/^(?:المعنى|الكليمة|الكلمة|الرقم|الجواب|التحيات|المفردات|مفردات|الترجمة|ترجمة|no\.?|nomor|arti|kata|kosakata|terjemahan|soal|pertanyaan|jawaban|kunci\s*jawaban)\b/iu', $plainCell)
                || preg_match('/(?:المعنى|الكليمة|الكلمة|الجواب|التحيات|المفردات|الترجمة|kunci\s*jawaban|kata\s*\/\s*istilah|kosakata|terjemahan)/iu', $plainCell)
            ) {
                $headerHits++;
            }
        }
        return $headerHits >= 2 || (count($nonEmpty) === 1 && preg_match('/^(?:المعنى|الكليمة|الكلمة|الرقم|الجواب|التحيات|المفردات|الترجمة)$/u', trim((string) preg_replace('/[\x{064B}-\x{065F}\x{0670}]/u', '', $nonEmpty[0]))));
    }

    private function parseTableRowsAsQuestions(array $rawRows, string $questionType, int $startNum): array
    {
        $items = [];
        $seq = $startNum;
        $activePromptPrefix = '';
        $ansColIdx = null;
        $headerColLabels = [];

        foreach ($rawRows as $row) {
            $cellsText = array_map(fn($c) => trim((string) ($c['text'] ?? '')), $row);
            $joined = trim(implode(' ', array_filter($cellsText)));
            if ($joined === '') {
                continue;
            }
            $rowSectionType = $this->detectSectionHeaderType($joined);
            if ($rowSectionType !== null) {
                $questionType = $rowSectionType;
                $activePromptPrefix = '';
                $ansColIdx = null;
                $headerColLabels = [];
                continue;
            }
            if ($this->isVocabularyTableHeaderRow($row)) {
                $joinedPlain = (string) preg_replace('/[\x{064B}-\x{065F}\x{0670}]/u', '', $joined);
                if (preg_match('/المعنى|معنى/u', $joinedPlain)) {
                    $activePromptPrefix = 'Arti / Makna: ';
                } elseif (preg_match('/الجواب|جواب/u', $joinedPlain)) {
                    $activePromptPrefix = 'Respon / Jawaban: ';
                } elseif (preg_match('/الترجمة|ترجمة|المفردات|مفردات|kosakata|terjemahan/iu', $joinedPlain)) {
                    $activePromptPrefix = 'Arti / Terjemahan: ';
                } elseif (preg_match('/المجرد|المزيد/u', $joinedPlain)) {
                    $activePromptPrefix = 'Mujarrad / Mazid & Ciri: ';
                }
                $ansColIdx = null;
                $headerColLabels = [];
                foreach ($row as $cIdx => $hCell) {
                    $hRaw = trim((string) ($hCell['text'] ?? ''));
                    $headerColLabels[$cIdx] = $hRaw;
                    $hNorm = (string) preg_replace('/[\x{064B}-\x{065F}\x{0670}]/u', '', $hRaw);
                    if (preg_match('/kunci\s*jawaban|jawaban|المعنى|الجواب|الترجمة|terjemahan/iu', $hNorm)) {
                        $ansColIdx = $cIdx;
                    }
                }
                continue;
            }

            $qNum = null;
            $promptParts = [];
            $htmlParts = [];
            $rowImg = null;
            $rowNeedsImg = false;
            $rowAnswer = null;
            $rowCheckedCategories = [];
            foreach ($row as $cIdx => $cell) {
                $t = trim((string) ($cell['text'] ?? ''));
                $h = trim((string) ($cell['html'] ?? ''));
                if ($rowImg === null && !empty($cell['image'])) {
                    $rowImg = $cell['image'];
                }
                if (!empty($cell['needs_image'])) {
                    $rowNeedsImg = true;
                }
                if ($t === '' || preg_match('/^[…\.ـ_\-\s—–]+$/u', $t)) {
                    continue;
                }
                // Checkmark-only column (e.g. "√" under "الفِعْلُ الْمُجَرَّدُ" / "الفِعْلُ الْمَزِيْدُ"): capture category into answer key, never leak "√" into student question text
                if (preg_match('/^[✓✔√\s]+$/u', $t)) {
                    $colLabel = trim((string) ($headerColLabels[$cIdx] ?? ''));
                    if ($colLabel !== '') {
                        $rowCheckedCategories[] = $colLabel;
                    }
                    continue;
                }
                $normT = $this->normalizeLeadingArabicDigits($t);
                if ($qNum === null && preg_match('/^(\d{1,3})\s*[\.\)]?$/', $normT, $nm)) {
                    $qNum = intval($nm[1]);
                    continue;
                }
                if ($qNum === null && preg_match('/^(\d{1,3})\s*[\.\)]\s*(.+)$/us', $normT, $nm)) {
                    $qNum = intval($nm[1]);
                    $t = trim($nm[2]);
                    $h = $this->stripNumberPrefixFromHtml($h, $t);
                }
                if ($ansColIdx !== null && $cIdx === $ansColIdx && !empty($promptParts)) {
                    $rowAnswer = $t;
                    continue;
                }
                $promptParts[] = $t;
                $htmlParts[] = $h !== '' ? $h : '<p>' . e($t) . '</p>';
            }

            $promptPlain = trim(implode(' — ', $promptParts));
            if ($promptPlain === '' && !$rowImg && !$rowNeedsImg) {
                continue;
            }
            if (!$qNum) {
                $qNum = $seq;
            }
            $seq = $qNum + 1;

            if ($questionType === 'short_answer' && $activePromptPrefix !== '' && !str_contains($promptPlain, ':')) {
                $promptPlain = $activePromptPrefix . $promptPlain;
                $promptHtml = '<p><strong>' . e($activePromptPrefix) . '</strong>' . strip_tags(implode(' ', $htmlParts), '<b><strong><i><em><u><sup><sub>') . '</p>';
            } else {
                $promptHtml = implode('', $htmlParts);
            }

            $qItem = $this->initEmptyQuestion($qNum, $questionType, $promptPlain, $promptHtml, $rowImg);
            if ($rowNeedsImg && empty($qItem['question_image'])) {
                $qItem['needs_image'] = true;
            }
            if (!empty($rowCheckedCategories)) {
                $catStr = implode(', ', $rowCheckedCategories);
                $qItem['correct_answer'] = $rowAnswer !== null ? ($catStr . ' — ' . $rowAnswer) : $catStr;
            } elseif ($rowAnswer !== null) {
                $qItem['correct_answer'] = $rowAnswer;
            }
            if ($promptHtml !== '' && !str_starts_with($qItem['question_text'], '<p><p>')) {
                $qItem['question_text'] = str_starts_with($promptHtml, '<p>') ? $promptHtml : '<p>' . $promptHtml . '</p>';
            } else {
                $qItem['question_text'] = $promptHtml;
            }
            $items[] = $qItem;
        }

        return $items;
    }

    private function classifyStructuredTable(array $rawRows, ?string $currentType = null): ?array
    {
        if (empty($rawRows)) {
            return null;
        }

        $header = $rawRows[0];
        $normHeader = array_map(fn($c) => strtolower(trim(preg_replace('/\s+/', ' ', $c['text']))), $header);
        $joinedHeader = implode(' | ', $normHeader);

        if (count($rawRows) >= 2) {
            // 1. Matching Table (e.g. "KOLOM A | JAWABAN | KOLOM B", "NO. | المِهْنَةُ (PROFESI) | KUNCI JAWABAN | PILIHAN JAWABAN", or "... | ISTILAH")
            $hasTrueFalseWords = preg_match('/(?:^|\b|\()(?:benar|salah|ص|خ)(?:\b|\)|$)/iu', $joinedHeader);
            $hasMatchingHeader = str_contains($joinedHeader, 'kolom b')
                || str_contains($joinedHeader, 'pasangan')
                || (str_contains($joinedHeader, 'pilihan') && !$hasTrueFalseWords)
                || (str_contains($joinedHeader, 'istilah') && !$hasTrueFalseWords && count($header) >= 3)
                || (str_contains($joinedHeader, 'kolom a') && count($header) >= 2)
                || ($currentType === 'matching' && count($header) >= 3 && (str_contains($joinedHeader, 'kunci') || str_contains($joinedHeader, 'jawaban')));

            if ($hasMatchingHeader) {
                $noIdx = null;
                $leftIdx = null;
                $ansIdx = null;
                $rightIdx = null;
                $istilahIdx = null;
                foreach ($normHeader as $i => $h) {
                    if ($h === 'no' || $h === 'no.' || $h === 'nomor') $noIdx = $i;
                    elseif (str_contains($h, 'kolom a') || str_contains($h, 'pernyataan') || str_contains($h, 'soal') || str_contains($h, 'profesi') || str_contains($h, 'premis')) $leftIdx = $i;
                    elseif ($h === 'jawaban' || $h === 'kunci' || $h === 'jwb' || str_contains($h, 'kunci')) $ansIdx = $i;
                    elseif (str_contains($h, 'kolom b') || str_contains($h, 'pasangan') || str_contains($h, 'pilihan') || str_contains($h, 'opsi')) $rightIdx = $i;
                    elseif (str_contains($h, 'istilah')) $istilahIdx = $i;
                }
                if ($istilahIdx !== null) {
                    if ($leftIdx !== null && $rightIdx === null) {
                        $rightIdx = $istilahIdx;
                    } elseif ($leftIdx === null) {
                        $leftIdx = $istilahIdx;
                    }
                }
                // Fallback: pick first unassigned column as leftIdx when rightIdx is known
                if ($leftIdx === null && $rightIdx !== null) {
                    foreach ($normHeader as $i => $h) {
                        if ($i !== $noIdx && $i !== $ansIdx && $i !== $rightIdx) {
                            $leftIdx = $i;
                            break;
                        }
                    }
                }
                if ($leftIdx !== null && $rightIdx !== null) {
                    return [
                        'type' => 'matching',
                        'has_header' => true,
                        'no_idx' => $noIdx,
                        'left_idx' => $leftIdx,
                        'ans_idx' => $ansIdx,
                        'right_idx' => $rightIdx,
                    ];
                }
            }

            // 2. True / False & 2-Option Binary Choice Table (e.g. "No | Pernyataan | B | S", "Kalimat Terbuka | Kalimat Tertutup", "Setuju | Tidak Setuju")
            $bIdx = null;
            $sIdx = null;
            $tfAnsIdx = null;
            $tfNoIdx = null;
            $tfStmtIdx = null;
            foreach ($normHeader as $i => $h) {
                $hNoHarakat = (string) preg_replace('/[\x{064B}-\x{065F}\x{0670}]/u', '', $h);
                if ($h === 'no' || $h === 'no.' || $h === 'nomor') $tfNoIdx = $i;
                elseif (str_contains($h, 'pernyataan') || str_contains($h, 'soal') || (str_contains($h, 'kalimat') && !preg_match('/terbuka|tertutup|positif|negatif|tanya|perintah/iu', $h)) || str_contains($hNoHarakat, 'جملة')) $tfStmtIdx = $i;
                elseif (preg_match('/(?:^|\b|\()(?:b|benar|ص)(?:\b|\)|$)/iu', $hNoHarakat) && !preg_match('/(?:salah|خ|b\/s)/iu', $hNoHarakat)) $bIdx = $i;
                elseif (preg_match('/(?:^|\b|\()(?:s|salah|خ)(?:\b|\)|$)/iu', $hNoHarakat) && !preg_match('/(?:benar|ص|b\/s)/iu', $hNoHarakat)) $sIdx = $i;
                elseif ($h === 'jawaban' || $h === 'kunci' || str_contains($h, 'b/s') || str_contains($h, 'benar/salah')) $tfAnsIdx = $i;
            }
            if ($tfStmtIdx === null && (($bIdx !== null && $sIdx !== null) || ($currentType === 'true_false' && $tfAnsIdx !== null))) {
                foreach ($normHeader as $i => $h) {
                    if ($i !== $tfNoIdx && $i !== $bIdx && $i !== $sIdx && $i !== $tfAnsIdx) {
                        $tfStmtIdx = $i;
                        break;
                    }
                }
            }

            $leftLabel = null;
            $rightLabel = null;
            if ($bIdx === null && $sIdx === null && $tfAnsIdx === null && count($header) >= 3) {
                if ($tfStmtIdx === null) {
                    foreach ($normHeader as $i => $h) {
                        if ($i !== $tfNoIdx && $i < count($header) - 2) {
                            $tfStmtIdx = $i;
                            break;
                        }
                    }
                }
                if ($tfStmtIdx !== null) {
                    $remainingCols = [];
                    foreach ($normHeader as $i => $h) {
                        if ($i !== $tfNoIdx && $i !== $tfStmtIdx) {
                            $remainingCols[] = $i;
                        }
                    }
                    if (count($remainingCols) === 2) {
                        $c1Text = $normHeader[$remainingCols[0]] ?? '';
                        $c2Text = $normHeader[$remainingCols[1]] ?? '';
                        $knownBinaryPair = preg_match('/(?:terbuka|setuju|sesuai|fakta|ya|positif|wajib|halal|mudzakkar|muzakkar)\b/iu', $c1Text)
                            && preg_match('/(?:tertutup|tidak\s+setuju|tidak\s+sesuai|opini|tidak|negatif|sunnah|haram|muannats|muannas)\b/iu', $c2Text);

                        $binaryDataVotes = 0;
                        $longTextVotes = 0;
                        for ($ri = 1; $ri < count($rawRows); $ri++) {
                            $rCell1 = trim((string) ($rawRows[$ri][$remainingCols[0]]['text'] ?? ''));
                            $rCell2 = trim((string) ($rawRows[$ri][$remainingCols[1]]['text'] ?? ''));
                            if (preg_match('/✓|✔|√/u', $rCell1) || preg_match('/✓|✔|√/u', $rCell2)
                                || (($rCell1 === '' || mb_strlen($rCell1) <= 5) && ($rCell2 === '' || mb_strlen($rCell2) <= 5) && ($rCell1 !== '' || $rCell2 !== ''))
                            ) {
                                $binaryDataVotes++;
                            } elseif (mb_strlen($rCell1) > 15 && mb_strlen($rCell2) > 15) {
                                $longTextVotes++;
                            }
                        }

                        if ($knownBinaryPair || ($currentType === 'true_false' && $binaryDataVotes >= 1 && $longTextVotes === 0)) {
                            $bIdx = $remainingCols[0];
                            $sIdx = $remainingCols[1];
                            $fmtLabel = function (string $raw): string {
                                $t = trim(preg_replace('/\s+/', ' ', $raw));
                                return ($t !== '' && mb_strtoupper($t, 'UTF-8') === $t)
                                    ? mb_convert_case(mb_strtolower($t, 'UTF-8'), MB_CASE_TITLE, 'UTF-8')
                                    : $t;
                            };
                            $rawL = trim((string) ($header[$bIdx]['text'] ?? ''));
                            $rawR = trim((string) ($header[$sIdx]['text'] ?? ''));
                            if ($rawL !== '') $leftLabel = $fmtLabel($rawL);
                            if ($rawR !== '') $rightLabel = $fmtLabel($rawR);
                        }
                    }
                }
            }

            if ($tfStmtIdx !== null && (($bIdx !== null && $sIdx !== null) || $tfAnsIdx !== null)) {
                return [
                    'type' => 'true_false',
                    'has_header' => true,
                    'no_idx' => $tfNoIdx,
                    'stmt_idx' => $tfStmtIdx,
                    'b_idx' => $bIdx,
                    's_idx' => $sIdx,
                    'ans_idx' => $tfAnsIdx,
                    'left_label' => $leftLabel,
                    'right_label' => $rightLabel,
                ];
            }
        }

        // 3. Headerless (or custom-header / per-question 1-row) 2-to-4-col Matching table detection
        $colCount = count($header);
        if ($colCount >= 2 && $colCount <= 4) {
            $matchVotes = 0;
            $singleRowFallback = false;
            foreach ($rawRows as $r) {
                if (count($r) !== $colCount) continue;
                $lastText = trim($r[$colCount - 1]['text']);
                $hasNumLeft = preg_match('/^\d{1,3}(?:\.|$)/', trim($r[0]['text'])) || ($colCount >= 3 && preg_match('/^\d{1,3}(?:\.|$)/', trim($r[1]['text'])));
                $hasOptRight = (bool) preg_match('/^[A-Za-z][\.\)]\s+/', $lastText);
                if ($hasNumLeft && $hasOptRight) {
                    $matchVotes++;
                } elseif ($currentType === 'matching' && $hasOptRight && trim($r[0]['text']) !== '') {
                    $singleRowFallback = true;
                }
            }
            if ($matchVotes >= 2 || ($currentType === 'matching' && ($matchVotes >= 1 || $singleRowFallback))) {
                $row0First = trim($header[0]['text'] ?? '');
                $row0Last = trim($header[$colCount - 1]['text'] ?? '');
                $row0LooksLikeData = preg_match('/^\d{1,3}(?:\.|$)/', $row0First) || preg_match('/^[A-Za-z][\.\)]\s+/', $row0Last);
                $row0HasHeaderLabel = count($rawRows) >= 2 && !$row0LooksLikeData && preg_match('/\b(no|nomor|pernyataan|soal|kunci|jawaban|pilihan|pasangan|istilah|kolom|opsi)\b/i', $joinedHeader);

                return [
                    'type' => 'matching',
                    'has_header' => (bool) $row0HasHeaderLabel,
                    'no_idx' => $colCount === 4 ? 0 : null,
                    'left_idx' => $colCount === 4 ? 1 : 0,
                    'ans_idx' => $colCount === 4 ? 2 : ($colCount === 3 ? 1 : null),
                    'right_idx' => $colCount - 1,
                ];
            }
        }

        return null;
    }

    private function parseMatchingTableRows(array $rawRows, array $meta): array
    {
        $items = [];
        $allRightPool = [];
        $startIdx = !empty($meta['has_header']) ? 1 : 0;
        $seq = 1;

        for ($r = $startIdx; $r < count($rawRows); $r++) {
            $row = $rawRows[$r];
            $noText = $meta['no_idx'] !== null ? trim($row[$meta['no_idx']]['text'] ?? '') : '';
            $leftCell = $row[$meta['left_idx']] ?? ['text' => '', 'html' => '', 'image' => null];
            $ansText = $meta['ans_idx'] !== null ? trim($row[$meta['ans_idx']]['text'] ?? '') : '';
            $rightCell = $row[$meta['right_idx']] ?? ['text' => '', 'html' => '', 'image' => null];

            $leftPlain = trim($leftCell['text']);
            $leftHtml = trim($leftCell['html']);
            $rightPlain = trim($rightCell['text']);

            if ($leftPlain === '' && $rightPlain === '' && empty($leftCell['image'])) {
                continue;
            }

            // Parse right option letter & text (e.g. "A. Sesungguhnya rahmat-Ku...")
            $rightLetter = chr(65 + count($items));
            $rightCleanText = $rightPlain;
            if (preg_match('/^\(?([A-Za-z])\s*[\.\)]\s*(.+)$/us', $rightPlain, $rm)) {
                $rightLetter = strtoupper($rm[1]);
                $rightCleanText = trim(preg_replace('/\s+/', ' ', $rm[2]));
            }
            if ($rightCleanText !== '') {
                $allRightPool[] = [
                    'matching_right_letter' => $rightLetter,
                    'matching_right_text' => $rightCleanText,
                ];
            }

            // Skip distractor-only rows (right-side choice without left premise) so no blank question is emitted
            if ($leftPlain === '' && empty($leftCell['image'])) {
                continue;
            }

            $qNum = null;
            if (preg_match('/(\d{1,3})/', $noText, $nm)) {
                $qNum = intval($nm[1]);
            } elseif (preg_match('/^(\d{1,3})\s*[\.\)]\s*(.+)$/us', $leftPlain, $lm)) {
                $qNum = intval($lm[1]);
                $leftPlain = trim($lm[2]);
                $leftHtml = $this->stripNumberPrefixFromHtml($leftHtml, $leftPlain);
            }
            if (!$qNum) {
                $qNum = $seq;
            }
            $seq = $qNum + 1;

            $ansLetter = null;
            if (preg_match('/^([A-Za-z])(?:\s*[\.\)]|$)/u', $ansText, $am)) {
                $ansLetter = strtoupper($am[1]);
            }

            $qItem = $this->initEmptyQuestion($qNum, 'matching', $leftPlain, $leftHtml ?: e($leftPlain), $leftCell['image'] ?? null);
            $qItem['matching_right_text'] = $rightCleanText;
            $qItem['matching_right_letter'] = $rightLetter;
            $qItem['matching_raw_ans_text'] = ($ansLetter === null && $ansText !== '') ? $ansText : null;
            $qItem['correct_answer'] = $ansLetter ?: $rightLetter;
            // Ensure question_text doesn't double-wrap <p><p>...</p></p> if $leftHtml already has <p>
            if (str_starts_with($leftHtml, '<p>')) {
                $qItem['question_text'] = $leftHtml;
            }
            $items[] = $qItem;
        }

        // Resolve word/phrase answer keys (e.g. "Quraisy" -> "H" or Arabic text ignoring harakat) against parsed right-column options
        $normTxt = function (string $s): string {
            $stripped = (string) preg_replace('/[\x{064B}-\x{065F}\x{0670}]/u', '', $s);
            return strtolower(trim((string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', $stripped)));
        };
        $candidates = !empty($allRightPool) ? $allRightPool : $items;
        foreach ($items as &$it) {
            if (empty($it['matching_raw_ans_text'])) {
                unset($it['matching_raw_ans_text']);
                continue;
            }
            $targetNorm = $normTxt((string) $it['matching_raw_ans_text']);
            unset($it['matching_raw_ans_text']);
            if ($targetNorm === '') {
                continue;
            }
            $bestLetter = null;
            $bestScore = 0;
            foreach ($candidates as $cand) {
                $candNorm = $normTxt((string) ($cand['matching_right_text'] ?? ''));
                if ($candNorm === '') continue;
                if ($candNorm === $targetNorm) {
                    $bestLetter = $cand['matching_right_letter'];
                    break;
                }
                if (str_contains($candNorm, $targetNorm) || str_contains($targetNorm, $candNorm)) {
                    $bestLetter = $cand['matching_right_letter'];
                    $bestScore = 999;
                } elseif ($bestScore < 999) {
                    $wordsA = array_filter(explode(' ', $targetNorm));
                    $wordsB = array_filter(explode(' ', $candNorm));
                    $common = count(array_intersect($wordsA, $wordsB));
                    if ($common > $bestScore) {
                        $bestScore = $common;
                        $bestLetter = $cand['matching_right_letter'];
                    }
                }
            }
            if ($bestLetter !== null) {
                $it['correct_answer'] = $bestLetter;
            }
        }
        unset($it);

        return $items;
    }

    private function parseTrueFalseTableRows(array $rawRows, array $meta): array
    {
        $items = [];
        $startIdx = !empty($meta['has_header']) ? 1 : 0;
        $seq = 1;

        for ($r = $startIdx; $r < count($rawRows); $r++) {
            $row = $rawRows[$r];
            $noText = $meta['no_idx'] !== null ? trim($row[$meta['no_idx']]['text'] ?? '') : '';
            $stmtCell = $row[$meta['stmt_idx']] ?? ['text' => '', 'html' => '', 'image' => null];

            $stmtPlain = trim($stmtCell['text']);
            $stmtHtml = trim($stmtCell['html']);
            if ($stmtPlain === '' && empty($stmtCell['image']) && empty($stmtCell['needs_image'])) {
                continue;
            }

            $qNum = null;
            if (preg_match('/(\d{1,3})/', $noText, $nm)) {
                $qNum = intval($nm[1]);
            } elseif (preg_match('/^(\d{1,3})\s*[\.\)]\s*(.+)$/us', $stmtPlain, $sm)) {
                $qNum = intval($sm[1]);
                $stmtPlain = trim($sm[2]);
                $stmtHtml = $this->stripNumberPrefixFromHtml($stmtHtml, $stmtPlain);
            }
            if (!$qNum) {
                $qNum = $seq;
            }
            $seq = $qNum + 1;

            $ans = 'B';
            if ($meta['b_idx'] !== null && $meta['s_idx'] !== null) {
                $bVal = trim($row[$meta['b_idx']]['text'] ?? '');
                $sVal = trim($row[$meta['s_idx']]['text'] ?? '');
                if ($sVal !== '' && $bVal === '') {
                    $ans = 'S';
                } elseif (preg_match('/✓|✔|√|v|x|s|خ/iu', $sVal) && !preg_match('/✓|✔|√|v|x|b|ص/iu', $bVal)) {
                    $ans = 'S';
                }
            } elseif ($meta['ans_idx'] !== null) {
                $ansRaw = strtoupper(trim($row[$meta['ans_idx']]['text'] ?? ''));
                if (str_starts_with($ansRaw, 'S') || str_contains($ansRaw, 'خ')) {
                    $ans = 'S';
                }
            }

            $qItem = $this->initEmptyQuestion($qNum, 'true_false', $stmtPlain, $stmtHtml ?: e($stmtPlain), $stmtCell['image'] ?? null, $stmtCell['image_position'] ?? 'left');
            $qItem['correct_answer'] = $ans;
            if (!empty($meta['left_label']) && !empty($meta['right_label'])) {
                $qItem['left_label'] = $meta['left_label'];
                $qItem['right_label'] = $meta['right_label'];
            }
            if (str_starts_with($stmtHtml, '<p>')) {
                $qItem['question_text'] = $stmtHtml;
            }
            if (empty($stmtCell['image']) && !empty($stmtCell['needs_image'])) {
                $qItem['needs_image'] = true;
            }
            if (!empty($stmtCell['extra_images'])) {
                $this->attachImagesToQuestion($qItem, $stmtCell['extra_images'], 'question');
            }
            $items[] = $qItem;
        }

        return $items;
    }

    private function extractParagraphContent(\DOMXPath $xp, \DOMNode $pNode, ZipArchive $zip, array $relsMap, array &$imagesCache): array
    {
        $plain = '';
        $html = '';
        $images = [];
        $imgSeenWithPrecedingText = false;
        $imgAnchorAlign = null;

        $processRunNode = function (\DOMNode $rNode) use ($xp, $zip, $relsMap, &$imagesCache, &$plain, &$html, &$images, &$imgSeenWithPrecedingText, &$imgAnchorAlign): void {
            // Check inline or anchored DrawingML (<a:blip>) or VML (<v:imagedata>) images in this run
            $imgRels = [];
            foreach ($xp->query('.//a:blip', $rNode) as $blip) {
                $rId = $blip->getAttribute('r:embed') ?: $blip->getAttributeNS('http://schemas.openxmlformats.org/officeDocument/2006/relationships', 'embed');
                if ($rId) $imgRels[] = $rId;
            }
            foreach ($xp->query('.//*[local-name()="imagedata"]', $rNode) as $vmlImg) {
                $rId = $vmlImg->getAttribute('r:id') ?: $vmlImg->getAttributeNS('http://schemas.openxmlformats.org/officeDocument/2006/relationships', 'id') ?: $vmlImg->getAttribute('o:relid');
                if ($rId) $imgRels[] = $rId;
            }
            foreach ($imgRels as $rId) {
                if (isset($relsMap[$rId])) {
                    $foundPath = $this->extractAndStoreZipImage($zip, $relsMap[$rId], $imagesCache);
                    if ($foundPath !== null && !in_array($foundPath, $images, true)) {
                        $isFirst = empty($images);
                        $images[] = $foundPath;
                        if ($isFirst) {
                            $imgSeenWithPrecedingText = trim($plain) !== '';
                            $anchorAlignNode = $xp->query('.//*[local-name()="anchor"]//*[local-name()="positionH"]/*[local-name()="align"]', $rNode)->item(0);
                            if ($anchorAlignNode) {
                                $aVal = strtolower(trim((string) $anchorAlignNode->nodeValue));
                                if (in_array($aVal, ['left', 'right'], true)) {
                                    $imgAnchorAlign = $aVal;
                                }
                            }
                        }
                    }
                }
            }

            $runText = '';
            foreach ($rNode->childNodes as $child) {
                if ($child->nodeName === 'w:t') {
                    $runText .= $child->nodeValue;
                } elseif ($child->nodeName === 'w:tab') {
                    $runText .= '   ';
                } elseif ($child->nodeName === 'w:br') {
                    $runText .= "\n";
                }
            }

            if ($runText === '') {
                return;
            }

            $normalizedRun = self::normalizeMathShorthandText($runText);
            $isBold = $xp->query('./w:rPr/w:b[not(@w:val="0") and not(@w:val="false")]', $rNode)->length > 0;
            $isItalic = $xp->query('./w:rPr/w:i[not(@w:val="0") and not(@w:val="false")]', $rNode)->length > 0;
            $isUnder = $xp->query('./w:rPr/w:u[@w:val and @w:val!="none"]', $rNode)->length > 0;
            $vertNode = $xp->query('./w:rPr/w:vertAlign', $rNode)->item(0);
            $vertVal = $vertNode ? $vertNode->getAttribute('w:val') : '';

            $plainRun = $normalizedRun;
            if ($vertVal === 'superscript') {
                $plainRun = $this->convertPlainScriptText($normalizedRun, self::SUPERSCRIPT_MAP) ?? $normalizedRun;
            } elseif ($vertVal === 'subscript') {
                $plainRun = $this->convertPlainScriptText($normalizedRun, self::SUBSCRIPT_MAP) ?? $normalizedRun;
            }
            $plain .= $plainRun;

            $chunkHtml = str_replace("\n", '<br>', e($normalizedRun));
            if ($vertVal === 'superscript') $chunkHtml = "<sup>{$chunkHtml}</sup>";
            elseif ($vertVal === 'subscript') $chunkHtml = "<sub>{$chunkHtml}</sub>";
            if ($isUnder) $chunkHtml = "<u>{$chunkHtml}</u>";
            if ($isItalic) $chunkHtml = "<i>{$chunkHtml}</i>";
            if ($isBold) $chunkHtml = "<b>{$chunkHtml}</b>";

            $html .= $chunkHtml;
        };

        $walkParagraph = function (\DOMNode $node) use (&$walkParagraph, $processRunNode, &$plain, &$html): void {
            foreach ($node->childNodes as $child) {
                if ($child->nodeType !== XML_ELEMENT_NODE) {
                    continue;
                }
                $local = $child->localName;
                if ($local === 'Fallback' || $local === 'pPr' || $local === 'rPr' || $local === 'bookmarkStart' || $local === 'bookmarkEnd') {
                    continue;
                }
                if ($local === 'oMath' || $local === 'oMathPara') {
                    $math = $this->convertOmmlNodeToMath($child);
                    if ($math['plain'] !== '') {
                        $plain .= $math['plain'];
                        $html .= $math['html'];
                    }
                    continue;
                }
                if ($child->nodeName === 'w:r') {
                    $processRunNode($child);
                    continue;
                }
                if ($child->hasChildNodes()) {
                    $walkParagraph($child);
                }
            }
        };

        $walkParagraph($pNode);

        $imagePath = $images[0] ?? null;
        $imagePosition = null;
        if ($imagePath !== null) {
            if ($imgAnchorAlign !== null) {
                $imagePosition = $imgAnchorAlign;
            } elseif (trim($plain) !== '') {
                $imagePosition = $imgSeenWithPrecedingText ? 'right' : 'left';
            }
        }

        return [
            'text' => $plain,
            'html' => $html,
            'image' => $imagePath,
            'extra_images' => array_slice($images, 1),
            'image_position' => $imagePosition,
        ];
    }

    private function convertPlainScriptText(string $str, array $map): ?string
    {
        if (!preg_match('/^(\s*)(.*?)(\s*)$/us', $str, $sp)) {
            return null;
        }
        $core = $sp[2];
        if ($core === '') {
            return $str;
        }
        $chars = preg_split('//u', $core, -1, PREG_SPLIT_NO_EMPTY);
        $out = '';
        foreach ($chars as $ch) {
            if (!isset($map[$ch])) {
                return null;
            }
            $out .= $map[$ch];
        }
        return $sp[1] . $out . $sp[3];
    }

    /**
     * Convert a Word OMML (<m:oMath> / <m:oMathPara>) XML subtree into readable plain text and HTML.
     */
    private function convertOmmlNodeToMath(\DOMNode $node): array
    {
        $wrapCompound = function (string $txt): string {
            $t = trim($txt);
            if ($t === '') return '';
            return preg_match('/[\s+\-*\/×÷:=]/u', $t) && !preg_match('/^\([^()]+\)$/u', $t) ? "({$t})" : $t;
        };
        $childByLocal = function (\DOMNode $el, string $name): ?\DOMNode {
            foreach ($el->childNodes as $c) {
                if ($c->nodeType === XML_ELEMENT_NODE && $c->localName === $name) return $c;
            }
            return null;
        };
        $childrenByLocal = function (\DOMNode $el, string $name): array {
            $list = [];
            foreach ($el->childNodes as $c) {
                if ($c->nodeType === XML_ELEMENT_NODE && $c->localName === $name) $list[] = $c;
            }
            return $list;
        };

        $convert = function (?\DOMNode $el) use (&$convert, $wrapCompound, $childByLocal, $childrenByLocal): array {
            if (!$el || $el->nodeType !== XML_ELEMENT_NODE) {
                return ['plain' => '', 'html' => ''];
            }
            $tag = $el->localName;

            if ($tag === 't') {
                $txt = self::normalizeMathShorthandText((string) preg_replace('/[\r\n]+/', ' ', $el->nodeValue ?? ''));
                return ['plain' => $txt, 'html' => e($txt)];
            }
            if (in_array($tag, ['rPr', 'ctrlPr', 'fPr', 'radPr', 'dPr', 'naryPr', 'barPr', 'accPr', 'sSupPr', 'sSubPr', 'sSubSupPr', 'funcPr', 'mPr'], true)) {
                return ['plain' => '', 'html' => ''];
            }
            if ($tag === 'r' || in_array($tag, ['oMath', 'oMathPara', 'e', 'num', 'den', 'sub', 'sup', 'deg', 'lim', 'fName'], true)) {
                $p = '';
                $h = '';
                foreach ($el->childNodes as $c) {
                    $part = $convert($c);
                    $p .= $part['plain'];
                    $h .= $part['html'];
                }
                $p = self::normalizeMathShorthandText($p);
                if ($h !== '' && (str_contains($h, '^') || stripos($h, 'sqrt') !== false)) {
                    $h = (string) preg_replace_callback('/(<[^>]+>)|([^<]+)/u', function ($m) {
                        return $m[1] !== '' ? $m[1] : self::normalizeMathShorthandText($m[2]);
                    }, $h);
                }
                return ['plain' => $p, 'html' => $h];
            }
            if ($tag === 'f') {
                $fPr = $childByLocal($el, 'fPr');
                $typeEl = $fPr ? $childByLocal($fPr, 'type') : null;
                $fType = strtolower((string) ($typeEl?->attributes?->getNamedItem('val')?->nodeValue ?? ''));
                $num = $convert($childByLocal($el, 'num'));
                $den = $convert($childByLocal($el, 'den'));
                $nPlain = trim($num['plain']);
                $dPlain = trim($den['plain']);
                if ($nPlain === '' && $dPlain === '') return ['plain' => '', 'html' => ''];
                if ($fType === 'nobar') {
                    return [
                        'plain' => "({$nPlain}; {$dPlain})",
                        'html' => '(' . trim($num['html']) . '; ' . trim($den['html']) . ')',
                    ];
                }
                return [
                    'plain' => $wrapCompound($nPlain) . '/' . $wrapCompound($dPlain),
                    'html' => e($wrapCompound($nPlain) . '/' . $wrapCompound($dPlain)),
                ];
            }
            if ($tag === 'sSup') {
                $base = $convert($childByLocal($el, 'e'));
                $sup = $convert($childByLocal($el, 'sup'));
                $bPlain = trim($base['plain']);
                $sPlain = trim($sup['plain']);
                if ($sPlain === '') return $base;
                $uSup = $this->convertPlainScriptText($sPlain, self::SUPERSCRIPT_MAP);
                return [
                    'plain' => $uSup !== null ? ($bPlain . $uSup) : ($bPlain . '^' . $wrapCompound($sPlain)),
                    'html' => trim($base['html']) . '<sup>' . trim($sup['html']) . '</sup>',
                ];
            }
            if ($tag === 'sSub') {
                $base = $convert($childByLocal($el, 'e'));
                $sub = $convert($childByLocal($el, 'sub'));
                $bPlain = trim($base['plain']);
                $sPlain = trim($sub['plain']);
                if ($sPlain === '') return $base;
                $uSub = $this->convertPlainScriptText($sPlain, self::SUBSCRIPT_MAP);
                return [
                    'plain' => $uSub !== null ? ($bPlain . $uSub) : ($bPlain . '_' . $wrapCompound($sPlain)),
                    'html' => trim($base['html']) . '<sub>' . trim($sub['html']) . '</sub>',
                ];
            }
            if ($tag === 'sSubSup') {
                $base = $convert($childByLocal($el, 'e'));
                $sub = $convert($childByLocal($el, 'sub'));
                $sup = $convert($childByLocal($el, 'sup'));
                $bPlain = trim($base['plain']);
                $subPlain = trim($sub['plain']);
                $supPlain = trim($sup['plain']);
                $uSub = $subPlain !== '' ? ($this->convertPlainScriptText($subPlain, self::SUBSCRIPT_MAP) ?? '_' . $wrapCompound($subPlain)) : '';
                $uSup = $supPlain !== '' ? ($this->convertPlainScriptText($supPlain, self::SUPERSCRIPT_MAP) ?? '^' . $wrapCompound($supPlain)) : '';
                return [
                    'plain' => $bPlain . $uSub . $uSup,
                    'html' => trim($base['html'])
                        . (trim($sub['html']) !== '' ? '<sub>' . trim($sub['html']) . '</sub>' : '')
                        . (trim($sup['html']) !== '' ? '<sup>' . trim($sup['html']) . '</sup>' : ''),
                ];
            }
            if ($tag === 'rad') {
                $deg = $convert($childByLocal($el, 'deg'));
                $expr = $convert($childByLocal($el, 'e'));
                $dPlain = trim($deg['plain']);
                $ePlain = trim($expr['plain']);
                $bodyPlain = mb_strlen($ePlain) > 1 && preg_match('/[\s+\-*\/×÷:=]/u', $ePlain) ? "({$ePlain})" : $ePlain;
                $bodyHtml = trim($expr['html']) !== $ePlain || $bodyPlain === $ePlain ? trim($expr['html']) : '(' . trim($expr['html']) . ')';
                if ($dPlain !== '' && $dPlain !== '2') {
                    $uDeg = $this->convertPlainScriptText($dPlain, self::SUPERSCRIPT_MAP);
                    return [
                        'plain' => ($uDeg ?? "({$dPlain})") . '√' . $bodyPlain,
                        'html' => '<sup>' . trim($deg['html']) . '</sup>√' . $bodyHtml,
                    ];
                }
                return ['plain' => '√' . $bodyPlain, 'html' => '√' . $bodyHtml];
            }
            if ($tag === 'd') {
                $dPr = $childByLocal($el, 'dPr');
                $begNode = $dPr ? $childByLocal($dPr, 'begChr') : null;
                $endNode = $dPr ? $childByLocal($dPr, 'endChr') : null;
                $sepNode = $dPr ? $childByLocal($dPr, 'sepChr') : null;
                $beg = $begNode ? ($begNode->attributes->getNamedItem('val')?->nodeValue ?? '(') : '(';
                $end = $endNode ? ($endNode->attributes->getNamedItem('val')?->nodeValue ?? ')') : ')';
                $sep = $sepNode ? ($sepNode->attributes->getNamedItem('val')?->nodeValue ?? '|') : '|';
                $eNodes = $childrenByLocal($el, 'e');
                $pParts = [];
                $hParts = [];
                foreach ($eNodes as $eNode) {
                    $c = $convert($eNode);
                    $pParts[] = trim($c['plain']);
                    $hParts[] = trim($c['html']);
                }
                return [
                    'plain' => $beg . implode($sep, $pParts) . $end,
                    'html' => e($beg) . implode(e($sep), $hParts) . e($end),
                ];
            }
            if ($tag === 'nary') {
                $nPr = $childByLocal($el, 'naryPr');
                $chrNode = $nPr ? $childByLocal($nPr, 'chr') : null;
                $chr = $chrNode ? ($chrNode->attributes->getNamedItem('val')?->nodeValue ?: '∫') : '∫';
                $sub = $convert($childByLocal($el, 'sub'));
                $sup = $convert($childByLocal($el, 'sup'));
                $expr = $convert($childByLocal($el, 'e'));
                $subP = trim($sub['plain']);
                $supP = trim($sup['plain']);
                return [
                    'plain' => trim($chr . ($subP !== '' ? '_' . $wrapCompound($subP) : '') . ($supP !== '' ? '^' . $wrapCompound($supP) : '') . ' ' . trim($expr['plain'])),
                    'html' => e($chr)
                        . (trim($sub['html']) !== '' ? '<sub>' . trim($sub['html']) . '</sub>' : '')
                        . (trim($sup['html']) !== '' ? '<sup>' . trim($sup['html']) . '</sup>' : '')
                        . ' ' . trim($expr['html']),
                ];
            }
            if ($tag === 'func') {
                $fName = $convert($childByLocal($el, 'fName'));
                $expr = $convert($childByLocal($el, 'e'));
                return [
                    'plain' => trim(trim($fName['plain']) . ' ' . trim($expr['plain'])),
                    'html' => trim(trim($fName['html']) . ' ' . trim($expr['html'])),
                ];
            }
            if ($tag === 'limLow' || $tag === 'limUpp') {
                $expr = $convert($childByLocal($el, 'e'));
                $lim = $convert($childByLocal($el, 'lim'));
                return [
                    'plain' => trim($expr['plain']) . '(' . trim($lim['plain']) . ')',
                    'html' => trim($expr['html']) . ($tag === 'limLow' ? '<sub>' : '<sup>') . trim($lim['html']) . ($tag === 'limLow' ? '</sub>' : '</sup>'),
                ];
            }
            if ($tag === 'm') {
                $rowsPlain = [];
                $rowsHtml = [];
                foreach ($childrenByLocal($el, 'mr') as $mr) {
                    $cPlain = [];
                    $cHtml = [];
                    foreach ($childrenByLocal($mr, 'e') as $eNode) {
                        $c = $convert($eNode);
                        $cPlain[] = trim($c['plain']);
                        $cHtml[] = trim($c['html']);
                    }
                    $rowsPlain[] = implode(', ', $cPlain);
                    $rowsHtml[] = implode(', ', $cHtml);
                }
                return ['plain' => implode('; ', $rowsPlain), 'html' => implode('; ', $rowsHtml)];
            }

            $p = '';
            $h = '';
            foreach ($el->childNodes as $c) {
                $part = $convert($c);
                $p .= $part['plain'];
                $h .= $part['html'];
            }
            return ['plain' => $p, 'html' => $h];
        };

        $res = $convert($node);
        $res['plain'] = self::normalizeMathShorthandText($res['plain']);
        return $res;
    }

    private function extractAndStoreZipImage(ZipArchive $zip, string $zipMemberPath, array &$cache): ?string
    {
        if (isset($cache[$zipMemberPath])) {
            return $cache[$zipMemberPath];
        }

        $ext = strtolower(pathinfo($zipMemberPath, PATHINFO_EXTENSION));
        if (!in_array($ext, self::ALLOWED_IMAGE_EXTS, true)) {
            return null;
        }

        $bytes = $zip->getFromName($zipMemberPath);
        if ($bytes === false || strlen($bytes) > 5242880) {
            return null;
        }

        $filename = 'exam-questions/docx_' . Str::random(16) . '.' . $ext;
        Storage::disk('public')->put($filename, $bytes);
        $cache[$zipMemberPath] = $filename;

        return $filename;
    }

    // -------------------------------------------------------------------------
    // Parsing State Machine Helpers
    // -------------------------------------------------------------------------

    private function isTemplateNoiseLine(string $line): bool
    {
        return (bool) preg_match('/^(?:TEMPLATE NASKAH SOAL|MTs AL-HASANAH\s*[—|-]\s*FORMAT|PETUNJUK PENGISIAN TEMPLATE:|\d+\.\s*(?:Tulis soal di bawah|Nomor soal ditulis|Baris \[Kunci|Mendukung tulisan Arab))/iu', $line);
    }

    private function isCoverInstructionLine(string $line): bool
    {
        return (bool) preg_match('/^(?:PETUNJUK\s+UMUM|Isilah\s+nama|Pergunakan\s+ballpoint|Dahulukan\s+menjawab|Periksalah\s+pekerjaan|Berilah\s+tanda\s+silang|Lembar\s+Soal|NAMA\s*:|KELAS\s*:|HARI\s*\/?\s*TANGGAL|WAKTU\s*:|\d+\.\s*(?:Berdo|Isilah\s+identitas|Isilah\s+nama|Pergunakan|Dahulukan|Periksalah|Bacalah\s+soal))/iu', $line);
    }

    private function isFooterClosingLine(string $line): bool
    {
        return (bool) preg_match('/^(?:kerjakan(?:\s*lah)?\s+soal\s+dengan\s+teliti|jangan\s+terburu|selamat\s+mengerjakan|semoga\s+sukses|---\s*akhir)/iu', $line);
    }

    private function normalizeLeadingArabicDigits(string $text): string
    {
        $converted = strtr($text, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]);
        return $converted;
    }

    private function normalizeOptionMarker(string $rawMarker): ?string
    {
        $clean = str_replace(["ا\u{0654}", "ا\u{0655}"], ['أ', 'إ'], trim($rawMarker));
        $clean = trim(preg_replace('/[\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}\x{FEFF}]/u', '', $clean));
        if (preg_match('/^[A-Ea-e]$/', $clean)) {
            return strtoupper($clean);
        }
        return self::ARABIC_OPTION_MAP[$clean] ?? null;
    }

    private function splitSoftBreakParagraphBlock(array $block): array
    {
        $textLines = preg_split('/\r?\n/', (string) ($block['text'] ?? ''));
        $htmlLines = preg_split('/<br\s*\/?>/i', (string) ($block['html'] ?? ''));
        $useHtmlLines = is_array($htmlLines) && count($htmlLines) === count($textLines);

        $subBlocks = [];
        $imgUsed = false;
        foreach ($textLines as $i => $tLine) {
            $tClean = trim((string) $tLine);
            $hClean = '';
            if ($useHtmlLines) {
                $candidateHtml = trim((string) ($htmlLines[$i] ?? ''));
                // Guard against unclosed inline tags across soft breaks
                if (substr_count($candidateHtml, '<') === substr_count($candidateHtml, '</') * 2) {
                    $hClean = $candidateHtml;
                }
            }
            if ($hClean === '' && $tClean !== '') {
                $hClean = e($tClean);
            }
            $subImg = (!$imgUsed && !empty($block['image'])) ? $block['image'] : null;
            if ($subImg !== null) {
                $imgUsed = true;
            }
            if ($tClean === '' && !$subImg) {
                continue;
            }
            $subBlocks[] = [
                'kind' => 'paragraph',
                'text' => $tClean,
                'html' => $hClean,
                'image' => $subImg,
                'extra_images' => $subImg ? ($block['extra_images'] ?? []) : [],
                'image_position' => $subImg ? ($block['image_position'] ?? null) : null,
            ];
        }
        return $subBlocks;
    }

    private function shouldDetachUpcomingPassage(string $line, array $current): bool
    {
        $hasOptions = !empty(array_filter($current['options'] ?? [], fn($v) => trim((string) $v) !== ''));
        $explicitRange = (bool) preg_match('/\buntuk\s+(?:menjawab\s+)?(?:pertanyaan\s+|soal\s+)?(?:nomor|no\.?)?\s*\d+/iu', $line)
            || (bool) preg_match('/^(?:untuk\s+soal|soal)\s+(?:nomor|no\.?)\s*\d+\s*(?:[-–]|s\.?d\.?)\s*\d+/iu', $line);

        if (!$hasOptions && !$explicitRange) {
            return false;
        }

        return $explicitRange
            || (bool) preg_match('/^(?:bacalah|simaklah|cermati(?:lah)?|amati(?:lah)?)\s+(?:teks|bacaan|paragraf|puisi|pantun|syair|gurindam|dialog|percakapan|penggalan|kutipan|surat|cerita|cerpen|novel|drama|berita|artikel|tajuk|iklan|grafik|tabel|infografis)\b/iu', $line);
    }

    private function isSectionSubInstructionLine(string $line): bool
    {
        $plainLine = trim((string) preg_replace('/[\x{064B}-\x{065F}\x{0670}]/u', '', $line));
        return (bool) preg_match('/^(?:Pilihlah\s+(?:satu|salah\s+satu|dua|lebih\s+dari|beberapa|jawaban)\s+.*|Berilah\s+tanda\s+(?:silang|centang).*|Tentukan\s+(?:Benar|pernyataan).*|Pasangkan(?:lah)?\s+.*|Cocokkan(?:lah)?\s+.*|Jodohkan(?:lah)?\s+.*|Isilah\s+(?:titik|kolom|kotak).*|Jawablah\s+pertanyaan.*|Kerjakan(?:lah)?\s+soal.*|Amati(?:lah)?\s+tabel.*|Perhatikan(?:lah)?\s+tabel.*|Petunjuk\s*:.*|Contoh\s*:.*|KOLOM\s+[AB]|JAWABAN|PG|PGK|BENAR\s*\/\s*SALAH|MENJODOHKAN|ISIAN\s+SINGKAT|URAIAN|(?:اختر|إختر|اكتب|أكتب|إكتب|اكمل|أكمل|اجب|أجب|صل|ضع|بين)\s+.*)$/iu', $plainLine);
    }

    private function isMatchingTableHeaderLine(string $line): bool
    {
        if (mb_strlen($line) > 140) {
            return false;
        }
        $norm = strtolower(trim(preg_replace('/\s+/', ' ', $line)));
        $hasLeft = (bool) preg_match('/\b(pernyataan|premis|kolom\s*a|soal)\b/u', $norm);
        $hasRight = (bool) preg_match('/\b(pilihan(\s+jawaban)?|pasangan|kolom\s*b|istilah)\b/u', $norm);
        return $hasLeft && $hasRight;
    }

    private function parseInlineMatchingStatement(string $text): ?array
    {
        $trimmed = trim($text);
        if ($trimmed === '') {
            return null;
        }
        // 3-to-4-column flattened matching row: "<premise> <KEY> <R>. <right text>"
        if (preg_match('/^(.+?)\s+([A-Z])\s+([A-Za-z])\s*[\.\)]\s+(\S.+)$/us', $trimmed, $m)) {
            $left = trim($m[1]);
            if ($left !== '' && !preg_match('/^\(?[A-Ea-e]\s*[\.\)]/u', $left)) {
                return [
                    'left' => $left,
                    'key' => strtoupper($m[2]),
                    'right_letter' => strtoupper($m[3]),
                    'right_text' => trim($m[4]),
                ];
            }
        }
        // 2-column flattened matching row: "<premise.> <R>. <right text>" or tab/multi-space separated
        if (preg_match('/^(.+?(?:[\.\?\!\:\)…\)]|\t|\s{2,}))\s*([A-Za-z])\s*[\.\)]\s+(\S.+)$/us', $trimmed, $m)) {
            $left = trim($m[1]);
            if (mb_strlen($left) >= 8 && !preg_match('/^\(?[A-Ea-e]\s*[\.\)]/u', $left)) {
                return [
                    'left' => $left,
                    'key' => null,
                    'right_letter' => strtoupper($m[2]),
                    'right_text' => trim($m[3]),
                ];
            }
        }
        return null;
    }

    private function detectSectionHeaderType(string $line): ?string
    {
        // Explicit bracket tags: [PG], [PGK], [BENAR_SALAH], [MENJODOHKAN], [ISIAN], [ESSAY]
        if (preg_match('/\[PGK\]|\[PG_KOMPLEKS\]/iu', $line)) return 'pg_complex';
        if (preg_match('/\[BENAR[_\s\/-]*SALAH\]|\[BS\]/iu', $line)) return 'true_false';
        if (preg_match('/\[MENJODOHKAN\]|\[MATCHING\]/iu', $line)) return 'matching';
        if (preg_match('/\[ISIAN(?:[_\s]*SINGKAT)?\]/iu', $line)) return 'short_answer';
        if (preg_match('/\[ESSAY\]|\[URAIAN\]/iu', $line)) return 'essay';
        if (preg_match('/\[PG\]/iu', $line)) return 'pg';

        // Tolerant bracketed headers (e.g. missing closing bracket like "[PILIHAN GANDA" or "[URAIAN")
        if (mb_strlen($line) <= 80 && str_contains($line, '[')) {
            if (preg_match('/\[[^\]]*(?:pilihan\s+ganda\s+kompleks|pg\s+kompleks)/iu', $line)) return 'pg_complex';
            if (preg_match('/\[[^\]]*(?:benar\s*\/\s*salah)/iu', $line)) return 'true_false';
            if (preg_match('/\[[^\]]*(?:menjodohkan)/iu', $line)) return 'matching';
            if (preg_match('/\[[^\]]*(?:isian(?:\s+singkat)?)/iu', $line)) return 'short_answer';
            if (preg_match('/\[[^\]]*(?:uraian|essay)/iu', $line)) return 'essay';
            if (preg_match('/\[[^\]]*(?:pilihan\s+ganda|pilihan\s+gand)/iu', $line)) return 'pg';
        }

        // Roman / numbered exam paper headers: "I. Pilihlah jawaban...", "I. PG", "II. Uraian", etc.
        if (preg_match('/^(?:[IVX]+\s*\.?\s*|[A-F]\.\s*)(?:pilihlah\s+jawaban|pilihan\s+ganda\s+kompleks|pg\s+kompleks|pgk|pilihan\s+ganda|pg\b|benar\s*\/\s*salah|menjodohkan|isian\s+singkat|uraian|essay)/iu', $line)) {
            if (preg_match('/kompleks|\bpgk\b/iu', $line)) return 'pg_complex';
            if (preg_match('/benar\s*\/\s*salah/iu', $line)) return 'true_false';
            if (preg_match('/menjodohkan/iu', $line)) return 'matching';
            if (preg_match('/isian/iu', $line)) return 'short_answer';
            if (preg_match('/uraian|essay/iu', $line)) return 'essay';
            return 'pg';
        }

        // Bare section title like "I. Pilihlah jawaban dibawah ini dengan tepat !!" or "I.   PG"
        if (preg_match('/^[IVX]+\.\s+(?:PG|Pilihlah\s+jawaban)/iu', $line)) {
            return 'pg';
        }

        return null;
    }

    private function isQuestionStartLine(string $line, ?array $current, array $existingQuestions): bool
    {
        if (!preg_match('/^(?:soal\s*no\.?\s*|no\.?\s*)?(\d{1,3})\s*([\.\)])\s*(.+)$/iu', $line, $m)) {
            return false;
        }
        $num = intval($m[1]);
        $delim = $m[2];
        $rest = trim($m[3]);

        if ($num < 1 || $num > 200 || $rest === '') {
            return false;
        }

        if (!$current) {
            return true;
        }

        if (!empty($current['is_unnumbered_preamble']) && $delim === '.') {
            return true;
        }

        // If current already collected options (PG/PGK) or matching pair text, next sequential number starts a new question
        $hasOptions = !empty($current['options']['A'] ?? '')
            || !empty($current['options']['B'] ?? '')
            || !empty($current['matching_right_text'] ?? '');
        if ($num === $current['question_number'] + 1) {
            return true;
        }

        if ($hasOptions && $num > $current['question_number']) {
            return true;
        }

        // Guard against embedded statement sub-lists like "1) ..." inside a question prompt before options
        if ($delim === ')' && !$hasOptions && $num <= 5) {
            return false;
        }

        // If user re-numbered starting from 1 in Section II (e.g. Uraian No. 1), allow starting when section switched
        if ($num === 1 && $current['question_number'] !== 1 && $hasOptions) {
            return true;
        }

        return $num > $current['question_number'] && ($num - $current['question_number']) <= 3;
    }

    private function stripNumberPrefixFromHtml(string $html, string $fallbackPlain): string
    {
        if ($html === '') {
            return e($fallbackPlain);
        }
        // Strip leading "<b>1. </b>" (paired wrapper) first so no orphan opening <b> leaks into question text
        $stripped = preg_replace('/^(\s*)<(b|strong|span)(?:\s[^>]*)?>\s*(?:soal\s*no\.?\s*|no\.?\s*)?\d{1,3}\s*[\.\)]\s*<\/\2>\s*/iu', '$1', $html, 1);
        if ($stripped === $html) {
            $stripped = preg_replace('/^(\s*(?:<(?:b|strong|span)[^>]*>\s*)*)(?:soal\s*no\.?\s*|no\.?\s*)?\d{1,3}\s*[\.\)]\s*/iu', '$1', $html, 1);
        }
        return trim($stripped) !== '' ? trim($stripped) : e($fallbackPlain);
    }

    private function extractOptionsFromTableRows(array $rawRows): array
    {
        $extracted = [];
        $markerOnlyRegex = '/^\(?(' . self::OPTION_MARKER_REGEX . ')\s*[\.\)]$/u';

        foreach ($rawRows as $row) {
            $nonEmptyCells = array_values(array_filter($row, fn($c) => trim((string) ($c['text'] ?? '')) !== ''));
            if (empty($nonEmptyCells)) {
                continue;
            }
            // Handle alternating [marker | optionText] columns (e.g. "أ." | "الإسم..." | "ج." | "الأدوات...")
            $idx = 0;
            $rowMatched = false;
            while ($idx < count($nonEmptyCells)) {
                $cellText = trim(str_replace(["ا\u{0654}", "ا\u{0655}", "\u{06D4}"], ['أ', 'إ', '.'], (string) ($nonEmptyCells[$idx]['text'] ?? '')));
                $cellHtml = trim((string) ($nonEmptyCells[$idx]['html'] ?? ''));
                if (preg_match($markerOnlyRegex, $cellText, $mm) && isset($nonEmptyCells[$idx + 1])) {
                    $letter = $this->normalizeOptionMarker($mm[1]);
                    $valText = trim((string) ($nonEmptyCells[$idx + 1]['text'] ?? ''));
                    if ($letter !== null && $valText !== '' && !preg_match($markerOnlyRegex, $valText)) {
                        $extracted[$letter] = $valText;
                        $rowMatched = true;
                        $idx += 2;
                        continue;
                    }
                }
                $parsedCell = $this->tryParseOptionLine($cellText, $cellHtml);
                if (!empty($parsedCell)) {
                    foreach ($parsedCell as $pLetter => $pVal) {
                        $extracted[$pLetter] = $pVal;
                    }
                    $rowMatched = true;
                } elseif (!$rowMatched) {
                    // Cell doesn't start with option marker -> abort if table looks like a non-option data table
                    return [];
                }
                $idx++;
            }
        }

        return count($extracted) >= 2 ? $extracted : [];
    }

    private function tryParseOptionLine(string $line, string $html): array
    {
        $cleanLine = str_replace(["ا\u{0654}", "ا\u{0655}", "\u{06D4}"], ['أ', 'إ', '.'], $line);
        $cleanLine = trim(preg_replace('/[\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}\x{FEFF}]/u', '', $cleanLine));
        $markerRegex = self::OPTION_MARKER_REGEX;
        $dualSuffix = '(?:\s*\(\s*' . $markerRegex . '\s*\))?';
        // Support multi-options on one line separated by tabs or 2+ spaces: "A. text   B. text" or "A (أ). ...   C (ج). ..."
        $chunks = preg_split('/(?:\t|\s{2,})(?=\(?' . $markerRegex . $dualSuffix . '\s*[\.\)])/u', $cleanLine);
        $result = [];

        // Rejoin alternating standalone marker chunks: ["أ.", "الإِسْمُ", "ج.", "الأَدَاوَتُ"]
        $normalizedChunks = [];
        for ($ci = 0; $ci < count($chunks); $ci++) {
            $ch = trim($chunks[$ci]);
            if (preg_match('/^\(?' . $markerRegex . $dualSuffix . '\s*[\.\)]$/u', $ch) && isset($chunks[$ci + 1])) {
                $normalizedChunks[] = $ch . ' ' . trim($chunks[$ci + 1]);
                $ci++;
            } elseif ($ch !== '') {
                $normalizedChunks[] = $ch;
            }
        }
        $chunks = $normalizedChunks;

        // Two-column option recovery: when left column lost its marker (e.g. "سُلَّامٌ   ج. بُسْتَانٌ" -> A + C, B + D)
        if (
            count($chunks) === 2
            && !preg_match('/^\(?' . $markerRegex . $dualSuffix . '\s*[\.\)]\s*/u', $chunks[0])
            && preg_match('/^\(?(' . $markerRegex . ')' . $dualSuffix . '\s*[\.\)]\s*(.*)$/u', $chunks[1], $rm)
        ) {
            $leftText = trim($chunks[0]);
            $rightLetter = $this->normalizeOptionMarker($rm[1]);
            $rightText = trim($rm[2]);
            $leftMap = ['C' => 'A', 'D' => 'B', 'B' => 'A'];
            if (
                $leftText !== ''
                && $rightLetter !== null
                && isset($leftMap[$rightLetter])
                && mb_strlen($leftText) <= 180
                && !preg_match('/^\d{1,3}\s*[\.\)]\s+/u', $leftText)
                && !preg_match('/(?:[?؟]|\.{3,}|…)\s*$/u', $leftText)
            ) {
                $result[$leftMap[$rightLetter]] = $leftText;
                foreach ($this->splitSequentialInlineOptions($rightLetter, $rightText) as $splitLetter => $splitVal) {
                    $result[$splitLetter] = $splitVal;
                }
                return $result;
            }
        }

        foreach ($chunks as $chunk) {
            $chunk = trim($chunk);
            if (preg_match('/^\(?(' . $markerRegex . ')' . $dualSuffix . '\s*[\.\)]\s*(.*)$/u', $chunk, $m)) {
                $letter = $this->normalizeOptionMarker($m[1]);
                if ($letter === null) {
                    return [];
                }
                $text = trim($m[2]);
                foreach ($this->splitSequentialInlineOptions($letter, $text) as $splitLetter => $splitVal) {
                    $result[$splitLetter] = $splitVal;
                }
            } elseif (!empty($result)) {
                return [];
            } else {
                return [];
            }
        }

        return $result;
    }

    /**
     * Split sequential or 2-column paired inline options merged on one line with a single space,
     * e.g. "A. Teks A B. Teks B" or 2-col Arabic "أ. ... ج. ..." -> ['A' => '...', 'C' => '...'].
     */
    private function splitSequentialInlineOptions(string $startLetter, string $text): array
    {
        $order = ['A', 'B', 'C', 'D', 'E'];
        $arabicCounterparts = [
            'B' => 'ب',
            'C' => 'ج|ت',
            'D' => 'د|ث',
            'E' => 'هـ|ه',
        ];
        $idx = array_search(strtoupper($startLetter), $order, true);
        if ($idx === false) {
            return [strtoupper($startLetter) => trim($text)];
        }

        $result = [];
        $currLetter = $order[$idx];
        $currText = trim($text);

        while ($idx + 1 < count($order)) {
            $matchedStep = null;
            foreach ([1, 2] as $step) {
                if ($idx + $step >= count($order)) {
                    continue;
                }
                $nextLetter = $order[$idx + $step];
                $nextAlts = isset($arabicCounterparts[$nextLetter])
                    ? '(?:' . $nextLetter . '|' . $arabicCounterparts[$nextLetter] . ')'
                    : $nextLetter;
                $pattern = '/^(.*?)\s+(?:\(' . $nextAlts . '\)|' . $nextAlts . '(?:\s*\(\s*' . self::OPTION_MARKER_REGEX . '\s*\))?\s*[\.\)])\s+(.+)$/su';
                if (preg_match($pattern, $currText, $m)) {
                    $left = trim($m[1]);
                    $right = trim($m[2]);
                    // Avoid splitting on standalone single-letter initials like "H. B. Jassin"
                    if ($left !== '' && !preg_match('/(?:^|\s)[A-Z]\.$/u', $left)) {
                        $result[$currLetter] = $left;
                        $currLetter = $nextLetter;
                        $currText = $right;
                        $idx += $step;
                        $matchedStep = $step;
                        break;
                    }
                }
            }
            if ($matchedStep === null) {
                break;
            }
        }

        $result[$currLetter] = $currText;
        return $result;
    }

    private function hasInlineOptionsSequence(string $text): bool
    {
        return (bool) preg_match('/(?:^|\s|[.…?!؟:])(?:A|أ|ا|إ|آ)(?:\s*\(\s*' . self::OPTION_MARKER_REGEX . '\s*\))?[\.\)]\s+.+?(?:\s|[.…?!؟:])(?:B|ب|C|ج|ت)(?:\s*\(\s*' . self::OPTION_MARKER_REGEX . '\s*\))?[\.\)]\s+/us', $text);
    }

    private function splitInlineOptionsIntoQuestion(array &$current, string $restPlain, bool $appendPrompt = false): void
    {
        $dualSuffix = '(?:\s*\(\s*' . self::OPTION_MARKER_REGEX . '\s*\))?';
        $parts = preg_split('/(?=(?:(?<=^)|(?<=\s)|(?<=[.…?!؟:]))' . self::OPTION_MARKER_REGEX . $dualSuffix . '[\.\)]\s+)/u', $restPlain);
        if (count($parts) <= 1) {
            return;
        }
        $prompt = trim((string) array_shift($parts));
        if ($prompt !== '') {
            if ($appendPrompt) {
                $current['question_text'] = $this->appendHtmlParagraph($current['question_text'] ?? '', e($prompt));
            } else {
                $current['question_text'] = '<p>' . e($prompt) . '</p>';
            }
        }
        foreach ($parts as $part) {
            if (preg_match('/^(' . self::OPTION_MARKER_REGEX . ')' . $dualSuffix . '[\.\)]\s*(.*)$/u', trim($part), $m)) {
                $letter = $this->normalizeOptionMarker($m[1]);
                if ($letter !== null) {
                    $current['options'][$letter] = trim($m[2]);
                }
            }
        }
    }

    private function tryApplyMetadataLine(string $line, array &$current, ?string &$lastTarget = null): bool
    {
        $matchedAny = false;

        // Parse bracketed tags: [Kunci: B] [Level: L1 | Kesukaran: mudah | Bobot: 1]
        if (preg_match_all('/\[([^\]]+)\]/u', $line, $bracketMatches)) {
            foreach ($bracketMatches[1] as $inner) {
                $segments = explode('|', $inner);
                foreach ($segments as $seg) {
                    if (preg_match('/^\s*(?:kunci|jawaban)\s*:\s*(.+)$/iu', $seg, $m)) {
                        $current['correct_answer'] = $this->normalizeAnswerKeyForType($current['question_type'], trim($m[1]));
                        $matchedAny = true;
                    } elseif (preg_match('/^\s*materi\s*:\s*(.+)$/iu', $seg, $m)) {
                        $current['material'] = trim($m[1]);
                        $matchedAny = true;
                    } elseif (preg_match('/^\s*indikator\s*:\s*(.+)$/iu', $seg, $m)) {
                        $current['indicator'] = trim($m[1]);
                        $matchedAny = true;
                    } elseif (preg_match('/^\s*level\s*:\s*(L[123])/iu', $seg, $m)) {
                        $current['cognitive_level'] = strtoupper($m[1]);
                        $matchedAny = true;
                    } elseif (preg_match('/^\s*kesukaran\s*:\s*(mudah|sedang|sukar)/iu', $seg, $m)) {
                        $current['difficulty_level'] = strtolower($m[1]);
                        $matchedAny = true;
                    } elseif (preg_match('/^\s*bobot\s*:\s*([\d\.]+)/iu', $seg, $m)) {
                        $wt = floatval($m[1]);
                        if ($wt > 0) {
                            $current['score_weight'] = round($wt, 2);
                            $current['weight_explicit'] = true;
                        }
                        $matchedAny = true;
                    } elseif (preg_match('/^\s*pasangan\s*:\s*(.+)$/iu', $seg, $m)) {
                        $current['matching_right_text'] = trim($m[1]);
                        $matchedAny = true;
                    }
                }
            }
            if ($matchedAny) {
                return true;
            }
        }

        // Plain metadata line like "Kunci: A", "Jawaban: B", "Kunci Jawaban (Skor Maksimal: 8):", or "Kunci Jawaban: (Skor Maksimal: 6)..."
        if (preg_match('/^(?:kunci\s*jawaban|pedoman\s*(?:penskoran|jawaban)|kunci|jawaban)\s*(?:[:=]\s*(?:\([^)]*\)\s*)?|(?:\([^)]*\)\s*)+[:=])\s*(.*)$/iu', $line, $m)) {
            $inlineVal = trim($m[1]);
            if ($inlineVal !== '') {
                $current['correct_answer'] = $this->normalizeAnswerKeyForType($current['question_type'], $inlineVal);
            }
            if (in_array($current['question_type'], ['essay', 'short_answer'], true)) {
                $lastTarget = 'correct_answer';
            } else {
                $lastTarget = null;
            }
            return true;
        }

        return false;
    }

    private function looksLikeBottomAnswerKeyTable(array $rawRows): bool
    {
        if (empty($rawRows)) {
            return false;
        }
        $firstJoined = strtolower(trim(implode(' ', array_map(fn($c) => trim((string) ($c['text'] ?? '')), $rawRows[0]))));
        if (preg_match('/\b(no|nomor)\b/i', $firstJoined) && preg_match('/\b(kunci|jawaban)\b/i', $firstJoined)) {
            return true;
        }
        $keyVotes = 0;
        foreach ($rawRows as $r) {
            $nonEmpty = array_values(array_filter(array_map(fn($c) => trim((string) ($c['text'] ?? '')), $r), fn($t) => $t !== ''));
            if (count($nonEmpty) >= 2 && preg_match('/^\d{1,3}[\.\)]?$/', $this->normalizeLeadingArabicDigits($nonEmpty[0]))) {
                $k = trim(str_replace(["ا\u{0654}", "ا\u{0655}"], ['أ', 'إ'], $nonEmpty[1]));
                if (preg_match('/^\(?(' . self::OPTION_MARKER_REGEX . ')\)?(?:\s|$|[\.\)—–\-:])/u', $k) || preg_match('/^(?:benar|salah|b|s)$/i', $k)) {
                    $keyVotes++;
                }
            }
        }
        return $keyVotes >= 2;
    }

    private function looksLikeBottomAnswerKeyLine(string $line): bool
    {
        $clean = trim(str_replace(["ا\u{0654}", "ا\u{0655}", "\u{06D4}"], ['أ', 'إ', '.'], $line));
        return (bool) preg_match('/^\d{1,3}\s*[\.\)\:\-]\s*(?:(?:[A-Ea-e](?:\s*[,;]\s*[A-Ea-e])+)|benar|salah|(?:[A-Ea-e]|أ|ا|إ|آ|ب|ج|ت|د|ث|هـ|ه)(?=\s*(?:[\.\)\(,;—–\-:]|\d|$)))(?:\s*\([A-Ea-e]\))?(?:\s+(?:\d{1,3}\s*[\.\)\:\-]|(?:[—–\-:]|\()\S*)|$)/iu', $clean)
            || (bool) preg_match('/^\d{1,3}\s*[\.\)\:\-]\s*(?:[A-Ea-e]|أ|ا|إ|آ|ب|ج|ت|د|ث|هـ|ه)\s*[\.\)]?\s*[—–\-:]/iu', $clean)
            || (bool) preg_match('/^\d{1,3}\s*[\.\)\:\-]\s*(?:أ|ا|إ|آ|ب|ج|ت|د|ث|هـ|ه)\s*\([A-Ea-e]\)/iu', $clean);
    }

    private function parseBottomAnswerKeysLine(string $line, array &$bottomKeys, bool $allowFreeText = false): void
    {
        $clean = trim(str_replace(["ا\u{0654}", "ا\u{0655}", "\u{06D4}"], ['أ', 'إ', '.'], $line));
        // Multi-item single line: e.g. "1. B   2. D   3. C" or "1. ب   2. د"
        $multiMatched = preg_match_all('/(\d{1,3})\s*[\.\)\:\-]\s*([A-Ea-e](?:\s*,\s*[A-Ea-e])*|benar|salah|(?:أ|ا|إ|آ|ب|ج|ت|د|ث|هـ|ه)(?:\s*\([A-Ea-e]\))?)(?=\s+\d{1,3}\s*[\.\)\:\-]|$)/iu', $clean, $matches, PREG_SET_ORDER);
        if ($multiMatched && count($matches) >= 2) {
            foreach ($matches as $m) {
                $bottomKeys[intval($m[1])] = trim($m[2]);
            }
            return;
        }

        // Single-item line (supports "1. B", "1. ب", "1. ب (B) teks", "1. ب (B) — teks", "1. A, C, D", "31. Benar")
        if (preg_match('/^(\d{1,3})\s*[\.\)\:\-]\s*(?:([A-Ea-e](?:\s*,\s*[A-Ea-e])+)|(' . self::OPTION_MARKER_REGEX . ')(?:\s*\(\s*([A-Ea-e])\s*\)(?:\s+.*)?|\s*[\.\)]?\s*(?:[—–\-:]\s*.*)?)?|(benar|salah))$/iu', $clean, $sm)) {
            $num = intval($sm[1]);
            if (!empty($sm[2])) {
                $bottomKeys[$num] = trim($sm[2]);
            } elseif (!empty($sm[4])) {
                $bottomKeys[$num] = strtoupper(trim($sm[4]));
            } elseif (!empty($sm[3])) {
                $bottomKeys[$num] = $this->normalizeOptionMarker($sm[3]) ?? trim($sm[3]);
            } elseif (!empty($sm[5])) {
                $bottomKeys[$num] = trim($sm[5]);
            }
            return;
        }

        if ($allowFreeText && preg_match('/^(\d{1,3})\s*[\.\)\:\-]\s*(\S.+)$/u', $clean, $fm)) {
            $bottomKeys[intval($fm[1])] = trim($fm[2]);
        }
    }

    private function initEmptyQuestion(int $qNum, string $type, string $plain, string $html, ?string $image, string $imagePosition = 'below'): array
    {
        $qItem = [
            'question_number' => $qNum,
            'question_type' => $type,
            'question_text' => $html !== '' ? '<p>' . $html . '</p>' : '',
            'question_image' => $image,
            'image_position' => in_array($imagePosition, ['below', 'right', 'left', 'above'], true) ? $imagePosition : 'below',
            'needs_image' => false,
            'options' => in_array($type, ['pg', 'pg_complex'], true)
                ? ['A' => '', 'B' => '', 'C' => '', 'D' => '']
                : null,
            'correct_answer' => null,
            'score_weight' => self::DEFAULT_WEIGHTS[$type] ?? 1.00,
            'weight_explicit' => false,
            'material' => null,
            'indicator' => null,
            'cognitive_level' => $type === 'essay' ? 'L3' : (in_array($type, ['pg_complex', 'matching'], true) ? 'L2' : 'L1'),
            'difficulty_level' => $type === 'essay' ? 'sukar' : 'sedang',
            'matching_right_text' => null,
        ];
        return $qItem;
    }

    private function attachImagesToQuestion(array &$question, array $imgPaths, string $target = 'question'): void
    {
        foreach ($imgPaths as $rawPath) {
            $path = ltrim(trim((string) $rawPath), '/');
            if ($path === '' || str_contains($path, '..')) {
                continue;
            }
            if ($target === 'correct_answer' && in_array($question['question_type'] ?? '', ['essay', 'short_answer'], true)) {
                $token = "[IMG:{$path}]";
                $curKey = trim((string) ($question['correct_answer'] ?? ''));
                if (!str_contains($curKey, $token)) {
                    $question['correct_answer'] = $curKey !== '' ? ($curKey . "\n" . $token) : $token;
                }
                continue;
            }
            if (empty($question['question_image'])) {
                $question['question_image'] = $path;
                $question['needs_image'] = false;
                continue;
            }
            $imgTag = '<p><img src="/storage/' . e($path) . '" alt="Gambar Soal" class="max-h-40 rounded border my-1 object-contain"></p>';
            $curHtml = trim((string) ($question['question_text'] ?? ''));
            if (!str_contains($curHtml, $path)) {
                $question['question_text'] = $curHtml !== '' ? ($curHtml . $imgTag) : $imgTag;
            }
        }
    }

    /**
     * Extract validated [IMG:exam-questions/...] and [IMG_PENDING] markers from pasted plain text.
     */
    private function extractPastedImageTokens(string $text): array
    {
        $images = [];
        $needsImage = false;
        $imagePosition = null;

        if (preg_match('/\[(?:IMG:exam-questions\/[A-Za-z0-9_\-\.]+\.(?:png|jpe?g|gif|webp)|IMG_PENDING)\]/iu', $text, $posMatch, PREG_OFFSET_CAPTURE)) {
            $tokenOffset = $posMatch[0][1];
            $tokenLen = strlen($posMatch[0][0]);
            $beforeRaw = substr($text, 0, $tokenOffset);
            $afterRaw = substr($text, $tokenOffset + $tokenLen);

            $beforeClean = trim((string) preg_replace('/^(?:soal\s*no\.?\s*|no\.?\s*)?\d{1,3}\s*[\.\)]\s*/iu', '', $beforeRaw));
            $beforeClean = trim((string) preg_replace('/\[(?:IMG:[^\]]*|IMG_PENDING)\]/iu', '', $beforeClean));
            $afterClean = trim((string) preg_replace('/\[(?:IMG:[^\]]*|IMG_PENDING|Kunci[^\]]*)\]/iu', '', $afterRaw));

            if ($beforeClean !== '') {
                $imagePosition = 'right';
            } elseif ($afterClean !== '') {
                $imagePosition = 'left';
            }
        }

        $cleaned = preg_replace_callback(
            '/\[IMG:(exam-questions\/[A-Za-z0-9_\-\.]+\.(?:png|jpe?g|gif|webp))\]/iu',
            function ($m) use (&$images) {
                $candidate = $m[1];
                if (!str_contains($candidate, '..') && !in_array($candidate, $images, true)) {
                    $images[] = $candidate;
                }
                return '';
            },
            $text
        );

        if (preg_match('/\[IMG_PENDING\]/iu', (string) $cleaned)) {
            $needsImage = true;
            $cleaned = preg_replace('/\[IMG_PENDING\]/iu', '', (string) $cleaned);
        }

        $cleaned = trim(preg_replace('/\s{2,}/u', ' ', (string) $cleaned));

        return [
            'text' => $cleaned,
            'image' => $images[0] ?? null,
            'extra_images' => array_slice($images, 1),
            'image_position' => $imagePosition,
            'needs_image' => $needsImage,
        ];
    }

    private function finalizeQuestionItem(array $item): array
    {
        $type = $item['question_type'];
        $stimulus = !empty($item['stimulus']) ? trim((string) $item['stimulus']) : null;
        if ($type === 'true_false') {
            $existingOpts = is_array($item['options']) ? $item['options'] : [];
            $ans = strtoupper((string) ($item['correct_answer'] ?? 'B'));
            if (str_starts_with($ans, 'S')) $ans = 'S';
            else $ans = 'B';
            $item['correct_answer'] = $ans;
            $opts = ['mode' => 'single', 'answer' => $ans];
            if ($stimulus) $opts['stimulus'] = $stimulus;
            $lLabel = trim((string) ($item['left_label'] ?? ($existingOpts['left_label'] ?? '')));
            $rLabel = trim((string) ($item['right_label'] ?? ($existingOpts['right_label'] ?? '')));
            if ($lLabel !== '' && $rLabel !== '') {
                $opts['left_label'] = $lLabel;
                $opts['right_label'] = $rLabel;
            }
            $item['options'] = $opts;
        } elseif ($type === 'matching') {
            $existingOpts = is_array($item['options']) ? $item['options'] : [];
            if (($existingOpts['mode'] ?? '') === 'matrix' && !empty($existingOpts['pairs'])) {
                $pairs = array_values($existingOpts['pairs']);
                $keyTokens = [];
                foreach ($pairs as $pIdx => $pair) {
                    $k = strtoupper(substr(trim((string) ($pair['key'] ?? chr(65 + $pIdx))), 0, 1)) ?: chr(65 + $pIdx);
                    $keyTokens[] = ($pIdx + 1) . '-' . $k;
                }
                $item['correct_answer'] = $item['correct_answer'] ?: implode(', ', $keyTokens);
                $opts = [
                    'mode' => 'matrix',
                    'pairs' => $pairs,
                ];
                if ($stimulus) $opts['stimulus'] = $stimulus;
                $item['options'] = $opts;
            } else {
                $ans = strtoupper(substr(trim((string) ($item['correct_answer'] ?? 'A')), 0, 1)) ?: 'A';
                $item['correct_answer'] = $ans;
                $opts = [
                    'mode' => 'single',
                    'right_text' => $item['matching_right_text'] ?? ($existingOpts['right_text'] ?? ''),
                    'key' => $ans,
                ];
                if ($stimulus) $opts['stimulus'] = $stimulus;
                $item['options'] = $opts;
            }
        } elseif (in_array($type, ['pg', 'pg_complex'], true)) {
            $opts = is_array($item['options']) ? $item['options'] : [];
            if (isset($opts['E']) && trim((string) $opts['E']) === '') {
                unset($opts['E']);
            }
            $item['options'] = $opts;
        } else {
            $item['options'] = null;
        }

        unset($item['matching_right_text'], $item['matching_right_letter'], $item['is_unnumbered_preamble'], $item['stimulus'], $item['left_label'], $item['right_label']);
        return $item;
    }

    private function normalizeAnswerKeyForType(string $type, string $rawKey): ?string
    {
        $clean = trim($rawKey);
        if ($clean === '') {
            return null;
        }
        if ($type === 'pg') {
            if (preg_match('/(' . self::OPTION_MARKER_REGEX . ')/u', str_replace(["ا\u{0654}", "ا\u{0655}"], ['أ', 'إ'], $clean), $m)) {
                return $this->normalizeOptionMarker($m[1]) ?? strtoupper($m[1]);
            }
            return strtoupper($clean);
        }
        if ($type === 'pg_complex') {
            $normClean = str_replace(["ا\u{0654}", "ا\u{0655}"], ['أ', 'إ'], $clean);
            $tokens = preg_split('/[\s,;.]+/u', $normClean, -1, PREG_SPLIT_NO_EMPTY);
            $mapped = array_filter(array_map(fn($t) => $this->normalizeOptionMarker($t), $tokens));
            $valid = array_values(array_unique(array_filter($mapped, fn($l) => in_array($l, ['A', 'B', 'C', 'D', 'E'], true))));
            sort($valid);
            return !empty($valid) ? implode(',', $valid) : strtoupper($clean);
        }
        if ($type === 'true_false') {
            $up = strtoupper($clean);
            return str_starts_with($up, 'S') ? 'S' : 'B';
        }
        return $clean;
    }

    private function appendHtmlParagraph(string $existingHtml, string $lineHtml): string
    {
        $chunk = '<p>' . $lineHtml . '</p>';
        return $existingHtml !== '' ? ($existingHtml . $chunk) : $chunk;
    }

    /**
     * Convert raw caret exponents (e.g. (-2)^{8}, b^{3}, 5^{14}) and sqrt(...) calls into readable math Unicode.
     */
    public static function normalizeMathShorthandText(string $text): string
    {
        if ($text === '' || (!str_contains($text, '^') && stripos($text, 'sqrt') === false)) {
            return $text;
        }
        $supMap = self::SUPERSCRIPT_MAP;
        $toSup = function (string $inner) use ($supMap): ?string {
            $chars = preg_split('//u', trim($inner), -1, PREG_SPLIT_NO_EMPTY);
            if (empty($chars)) {
                return null;
            }
            $out = '';
            foreach ($chars as $ch) {
                if (!isset($supMap[$ch])) {
                    return null;
                }
                $out .= $supMap[$ch];
            }
            return $out;
        };

        $out = preg_replace_callback('/\^\{([^{}\s]{1,12})\}/u', function ($m) use ($toSup) {
            $u = $toSup($m[1]);
            return $u !== null ? $u : $m[0];
        }, $text);

        $out = preg_replace_callback('/(?<=[\p{L}\d\)])\^(-?\d{1,3})\b/u', function ($m) use ($toSup) {
            $u = $toSup($m[1]);
            return $u !== null ? $u : $m[0];
        }, (string) $out);

        $out = preg_replace_callback('/(?<![a-zA-Z])sqrt\(\s*([^()<>]+?)\s*\)/iu', function ($m) {
            $inner = trim($m[1]);
            if ($inner === '') {
                return $m[0];
            }
            if (mb_strlen($inner) > 1 && preg_match('/[\s+\-*\/×÷:=]/u', $inner)) {
                return '√(' . $inner . ')';
            }
            return '√' . $inner;
        }, (string) $out);

        return (string) $out;
    }

    /**
     * Format text segments inside HTML cleanly for print views:
     * renders Word-style stacked fractions, column vectors, uniform superscripts/subscripts, and [IMG:...] key diagrams.
     */
    public static function formatPrintHtmlContent(string $html): string
    {
        if ($html === '') {
            return '';
        }

        $supBackMap = [
            '⁰' => '0', '¹' => '1', '²' => '2', '³' => '3', '⁴' => '4',
            '⁵' => '5', '⁶' => '6', '⁷' => '7', '⁸' => '8', '⁹' => '9',
            '⁺' => '+', '⁻' => '-', '⁼' => '=', '⁽' => '(', '⁾' => ')',
            'ⁿ' => 'n', 'ⁱ' => 'i', 'ᵒ' => 'o',
        ];
        $subBackMap = [
            '₀' => '0', '₁' => '1', '₂' => '2', '₃' => '3', '₄' => '4',
            '₅' => '5', '₆' => '6', '₇' => '7', '₈' => '8', '₉' => '9',
            '₊' => '+', '₋' => '-', '₌' => '=', '₍' => '(', '₎' => ')',
        ];

        $stripRedundantOuterParen = function (string $expr): string {
            $t = trim($expr);
            if (strlen($t) >= 2 && $t[0] === '(' && $t[strlen($t) - 1] === ')') {
                $depth = 0;
                $closesAtEnd = true;
                for ($i = 0; $i < strlen($t); $i++) {
                    if ($t[$i] === '(') $depth++;
                    elseif ($t[$i] === ')') {
                        $depth--;
                        if ($depth === 0 && $i < strlen($t) - 1) {
                            $closesAtEnd = false;
                            break;
                        }
                    }
                }
                if ($closesAtEnd) {
                    $inner = substr($t, 1, -1);
                    if (preg_match('/[\s+\-*×÷:=√()]|[⁰¹²³⁴⁵⁶⁷⁸⁹⁺⁻]/u', $inner)) {
                        return trim($inner);
                    }
                }
            }
            return $t;
        };

        $parts = preg_split('/(<[^>]+>)/u', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
        if (!is_array($parts)) {
            return $html;
        }

        foreach ($parts as $idx => $part) {
            if ($idx % 2 === 1 || $part === '') {
                continue;
            }
            $seg = self::normalizeMathShorthandText($part);

            // 1. Stacked column vectors like translation vector (4; 3)
            if (str_contains($seg, ';')) {
                $seg = preg_replace_callback(
                    '/\(\s*(-?\d{1,4})\s*;\s*(-?\d{1,4})\s*\)/u',
                    fn($m) => '<span class="math-vec"><span class="math-vec-paren">(</span><span class="math-vec-col"><span>' . $m[1] . '</span><span>' . $m[2] . '</span></span><span class="math-vec-paren">)</span></span>',
                    $seg
                );
            }

            // 2. Stacked math fractions (linear-time disjoint patterns, supports nested parens/powers/roots)
            if (str_contains((string) $seg, '/')) {
                $parenGroup = '\([^()<>]*(?:\([^()<>]*\)[^()<>]*)*\)';
                $mathSide = '(?:' . $parenGroup . '|[\p{L}\d]*√(?:\([^()<>]*\)|[\p{L}\d]+[⁰¹²³⁴⁵⁶⁷⁸⁹⁺⁻ⁿ]*)|[\p{L}\d]+[⁰¹²³⁴⁵⁶⁷⁸⁹⁺⁻ⁿ]*|[⁰¹²³⁴⁵⁶⁷⁸⁹⁺⁻]+)';
                $seg = preg_replace_callback(
                    '/(?<![\p{L}\d\/.,°])(?<!No\.\s)(?<!no\.\s)(?<!Hal\.\s)(?<!TP\s)(?<!Kelas\s)(' . $mathSide . ')\s*\/\s*(' . $mathSide . ')(?![\p{L}\d\/.])/u',
                    function ($m) use ($stripRedundantOuterParen) {
                        $num = trim($m[1]);
                        $den = trim($m[2]);
                        if (!preg_match('/\d|√|[⁰¹²³⁴⁵⁶⁷⁸⁹⁺⁻]/u', $num . $den)) {
                            return $m[0];
                        }
                        if (ctype_digit($num) && ctype_digit($den) && intval($num) >= 1900 && intval($den) >= 1900) {
                            return $m[0];
                        }
                        return '<span class="math-frac"><span class="math-frac-num">' . $stripRedundantOuterParen($num) . '</span><span class="math-frac-den">' . $stripRedundantOuterParen($den) . '</span></span>';
                    },
                    (string) $seg
                );
            }

            // 3. Render [IMG:exam-questions/...] markers (e.g. embedded key diagrams) cleanly as images
            if (str_contains((string) $seg, '[IMG:')) {
                $seg = preg_replace_callback(
                    '/\[IMG:(exam-questions\/[A-Za-z0-9_\-\.]+\.(?:png|jpe?g|gif|webp))\]/iu',
                    function ($m) {
                        $url = \App\Models\ExamPackage::resolveQuestionImageUrl($m[1]);
                        return $url ? ('<img src="' . e($url) . '" alt="Gambar Kunci" class="q-key-img">') : '';
                    },
                    (string) $seg
                );
            }

            $parts[$idx] = $seg;
        }

        $formatted = implode('', $parts);

        // 4. Render square/cube roots with vinculum top bar (atomic/non-backtracking inline body, skips tags & standalone (√))
        if (str_contains($formatted, '√')) {
            $inlineAtom = '(?:[^()<>]|<\/?(?:sup|sub|b|i|u|strong|em)>)';
            $sqrtParenBody = '(?:' . $inlineAtom . '|\(' . $inlineAtom . '*\))*+';
            $formatted = (string) preg_replace_callback(
                '/<[^>]+>(*SKIP)(*FAIL)|√(?:\((' . $sqrtParenBody . ')\)|([\p{L}\d]+(?:[⁰¹²³⁴⁵⁶⁷⁸⁹⁺⁻ⁿ]+|<sup>[^<>]*<\/sup>)*))/iu',
                function ($m) {
                    $body = isset($m[1]) && $m[1] !== '' ? trim($m[1]) : trim((string) ($m[2] ?? ''));
                    if ($body === '') {
                        return $m[0];
                    }
                    return '<span class="math-sqrt"><span class="math-sqrt-sign">√</span><span class="math-sqrt-body">' . $body . '</span></span>';
                },
                $formatted
            );
        }

        // 5. Render Unicode superscript/subscript runs outside HTML tags uniformly using <sup>/<sub>
        $formattedParts = preg_split('/(<[^>]+>)/u', $formatted, -1, PREG_SPLIT_DELIM_CAPTURE);
        if (is_array($formattedParts)) {
            foreach ($formattedParts as $idx => $part) {
                if ($idx % 2 === 1 || $part === '') {
                    continue;
                }
                $part = (string) preg_replace_callback('/([⁰¹²³⁴⁵⁶⁷⁸⁹⁺⁻⁼⁽⁾ⁿⁱᵒ]+)/u', fn($m) => '<sup>' . strtr($m[1], $supBackMap) . '</sup>', $part);
                $part = (string) preg_replace_callback('/([₀₁₂₃₄₅₆₇₈₉₊₋₌₍₎]+)/u', fn($m) => '<sub>' . strtr($m[1], $subBackMap) . '</sub>', $part);
                $formattedParts[$idx] = $part;
            }
            $formatted = implode('', $formattedParts);
        }

        return $formatted;
    }

    /**
     * Sanitize and format question HTML (preserving tables, lists, inline images, and math formatting) for print views.
     */
    public static function renderPrintQuestionHtml(?string $text): string
    {
        if (!$text) {
            return 'Soal belum diisi.';
        }
        if (strip_tags($text) !== $text) {
            $allowed = '<b><strong><i><em><u><s><strike><sub><sup><span><p><div><br><img><table><thead><tbody><tr><th><td><ul><ol><li>';
            $cleaned = strip_tags($text, $allowed);
            $cleaned = preg_replace('/\son[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $cleaned);
            $cleaned = preg_replace('/text-indent\s*:\s*-[^;"]+;?/i', 'text-indent:0;', $cleaned);
            $cleaned = preg_replace('/margin-left\s*:\s*-[^;"]+;?/i', 'margin-left:0;', $cleaned);
            return self::formatPrintHtmlContent((string) $cleaned);
        }
        return self::formatPrintHtmlContent(nl2br(e($text)));
    }
}
