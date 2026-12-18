import { jsPDF } from 'jspdf';
import autoTable from 'jspdf-autotable';

function yieldToUi() {
  return new Promise((resolve) => setTimeout(resolve, 0));
}

async function prepareLogoDataUrl(schoolProfile) {
  const candidates = [
    schoolProfile?.app_logo_data_uri,
    schoolProfile?.app_logo_url,
    '/logo.png'
  ].filter(Boolean);

  for (const src of candidates) {
    try {
      const dataUrl = await new Promise((resolve) => {
        const img = new Image();
        img.crossOrigin = 'anonymous';
        img.onload = () => {
          try {
            const canvas = document.createElement('canvas');
            const size = 160;
            canvas.width = size;
            canvas.height = size;
            const ctx = canvas.getContext('2d');
            ctx.drawImage(img, 0, 0, size, size);
            resolve(canvas.toDataURL('image/png'));
          } catch {
            resolve(null);
          }
        };
        img.onerror = () => resolve(null);
        img.src = src;
      });
      if (dataUrl) return dataUrl;
    } catch {
      // try next candidate
    }
  }
  return null;
}

function drawSummaryBoxes(doc, boxes, startY, marginX, contentW, pageH, marginBottom, isPortrait) {
  const boxH = isPortrait ? 12 : 13;
  let y = startY + 3;
  if (y + boxH + 4 > pageH - marginBottom) {
    doc.addPage();
    y = 10;
  }

  const colW = contentW / boxes.length;
  boxes.forEach((box, idx) => {
    const bx = marginX + idx * colW;
    doc.setFillColor(248, 250, 252);
    doc.setDrawColor(203, 213, 225);
    doc.setLineWidth(0.25);
    doc.rect(bx, y, colW, boxH, 'FD');

    doc.setFont('helvetica', 'normal');
    doc.setFontSize(isPortrait ? 6 : 6.8);
    doc.setTextColor(100, 116, 139);
    doc.text(String(box.label || '').toUpperCase(), bx + colW / 2, y + 4.3, { align: 'center' });

    doc.setFont('helvetica', 'bold');
    doc.setFontSize(isPortrait ? 7.8 : 9);
    const [r, g, b] = box.color || [15, 23, 42];
    doc.setTextColor(r, g, b);
    doc.text(String(box.value ?? '-'), bx + colW / 2, y + 9.8, { align: 'center' });
  });

  return y + boxH;
}

function drawSignatures(doc, exam, schoolProfile, startY, marginX, contentW, pageH, marginBottom, printedDate, isPortrait) {
  const sigBlockH = 28;
  let y = startY + 5;
  if (y + sigBlockH > pageH - marginBottom) {
    doc.addPage();
    y = 12;
  }

  const leftCenter = marginX + contentW * 0.25;
  const rightCenter = marginX + contentW * 0.75;
  const fSize = isPortrait ? 7.8 : 8.8;

  doc.setFont('helvetica', 'normal');
  doc.setFontSize(fSize);
  doc.setTextColor(15, 23, 42);
  doc.text(`Ciomas, ${printedDate}`, rightCenter, y, { align: 'center' });

  y += 4;
  doc.setFont('helvetica', 'bold');
  doc.text('Mengetahui,', leftCenter, y, { align: 'center' });
  doc.text('Guru Pengampu,', rightCenter, y, { align: 'center' });

  y += 3.8;
  doc.setFont('helvetica', 'normal');
  doc.text('Kepala MTs Al - Hasanah', leftCenter, y, { align: 'center' });
  doc.text(`Mata Pelajaran ${exam.subject?.name || ''}`, rightCenter, y, { align: 'center' });

  y += 14;
  doc.setFont('helvetica', 'bold');
  const principalName = String(schoolProfile?.principal_name || 'Kepala Madrasah');
  const teacherName = String(exam.teacher?.full_name || exam.teacher?.name || 'Guru Mata Pelajaran');
  doc.text(principalName, leftCenter, y, { align: 'center' });
  doc.text(teacherName, rightCenter, y, { align: 'center' });

  const pW = doc.getTextWidth(principalName);
  const tW = doc.getTextWidth(teacherName);
  doc.setDrawColor(15, 23, 42);
  doc.setLineWidth(0.3);
  doc.line(leftCenter - pW / 2, y + 0.8, leftCenter + pW / 2, y + 0.8);
  doc.line(rightCenter - tW / 2, y + 0.8, rightCenter + tW / 2, y + 0.8);
}

function drawKopAndMeta(doc, rep, rtype, schoolProfile, logoDataUrl, marginX, marginTop, contentW, isPortrait) {
  const exam = rep.exam || {};
  const qTypes = rep.question_types || [];
  const stats = rep.stats || {};
  const adjStats = rep.adjusted_stats || {};
  const analysis = rep.analysis_data || {};
  const students = rep.students || [];

  const titleMap = {
    grade_list: 'LEMBAR ANALISIS CAPAIAN NILAI ASESMEN PER BENTUK SOAL',
    adjusted: 'DAFTAR REKAPITULASI NILAI ASESMEN (NILAI JADI RAPOR)',
    analysis: 'LAPORAN ANALISIS BUTIR SOAL & DAYA SERAP ASESMEN',
    recap: 'REKAPITULASI KOREKSI NILAI ASLI & REMIDIAL ASESMEN'
  };

  let y = marginTop;
  const logoSize = isPortrait ? 14 : 16;

  if (logoDataUrl) {
    try {
      doc.addImage(logoDataUrl, 'PNG', marginX + 1, y, logoSize, logoSize, 'madrasah_logo', 'FAST');
    } catch {
      // ignore image error
    }
  } else {
    doc.setFillColor(17, 94, 89);
    doc.roundedRect(marginX + 1, y, logoSize, logoSize, 2, 2, 'F');
    doc.setTextColor(255, 255, 255);
    doc.setFont('helvetica', 'bold');
    doc.setFontSize(8);
    doc.text('MTS', marginX + 1 + logoSize / 2, y + logoSize / 2 + 1, { align: 'center' });
  }

  const centerX = marginX + contentW / 2;
  doc.setTextColor(51, 65, 85);
  doc.setFont('helvetica', 'bold');
  doc.setFontSize(isPortrait ? 7.5 : 8.5);
  doc.text(String(schoolProfile?.school_foundation || 'YAYASAN PENDIDIKAN ISLAM AL-HASANAH').toUpperCase(), centerX, y + 3, { align: 'center' });

  doc.setTextColor(15, 23, 42);
  doc.setFontSize(isPortrait ? 12 : 13.5);
  doc.text(String(schoolProfile?.school_name || 'MADRASAH TSANAWIYAH AL - HASANAH').toUpperCase(), centerX, y + 7.8, { align: 'center' });

  doc.setFont('helvetica', 'bold');
  doc.setFontSize(isPortrait ? 6.8 : 7.5);
  doc.setTextColor(71, 85, 105);
  doc.text(
    `${schoolProfile?.school_tagline || 'Madrasah Tsanawiyah Al - Hasanah Ciomas'} • Status: ${schoolProfile?.school_accreditation || 'TERAKREDITASI A'}`,
    centerX,
    y + 11.4,
    { align: 'center' }
  );

  doc.setFont('helvetica', 'normal');
  doc.setFontSize(isPortrait ? 6.4 : 7);
  doc.text(String(schoolProfile?.school_address || ''), centerX, y + 14.5, { align: 'center', maxWidth: contentW - logoSize * 2 - 8 });

  y += Math.max(logoSize, 16) + 1.5;
  doc.setDrawColor(15, 23, 42);
  doc.setLineWidth(0.6);
  doc.line(marginX, y, marginX + contentW, y);
  doc.setLineWidth(0.25);
  doc.line(marginX, y + 0.9, marginX + contentW, y + 0.9);

  y += 4.8;
  const docTitle = titleMap[rtype] || 'DOKUMEN KOREKSI ASESMEN';
  doc.setFont('helvetica', 'bold');
  doc.setFontSize(isPortrait ? 9 : 10.5);
  doc.setTextColor(15, 23, 42);
  doc.text(docTitle, centerX, y, { align: 'center' });
  const titleW = doc.getTextWidth(docTitle);
  doc.setLineWidth(0.35);
  doc.line(centerX - titleW / 2, y + 0.9, centerX + titleW / 2, y + 0.9);

  y += 4.2;
  doc.setFont('helvetica', 'bold');
  doc.setFontSize(isPortrait ? 7 : 8);
  doc.setTextColor(51, 65, 85);
  doc.text(
    `${exam.exam_type_full || 'Asesmen'} • SEMESTER ${exam.semester_label || 'GANJIL'} • TAHUN PELAJARAN ${exam.academic_year_label || '2026/2027'}`,
    centerX,
    y,
    { align: 'center' }
  );

  y += 2.8;
  const metaH = isPortrait ? 18 : 19.5;
  doc.setFillColor(248, 250, 252);
  doc.setDrawColor(203, 213, 225);
  doc.setLineWidth(0.25);
  doc.roundedRect(marginX, y, contentW, metaH, 1.5, 1.5, 'FD');

  const leftRows = [
    ['Mata Pelajaran', exam.subject?.name || '-'],
    ['Kelas / Rombel', `Kelas ${exam.class_room?.name || '-'}`],
    ['Guru Pengampu', exam.teacher?.full_name || exam.teacher?.name || '-'],
    ['Nama Paket Ujian', exam.title || '-']
  ];

  let rightRows;
  if (rtype === 'adjusted') {
    rightRows = [
      ['Jenis Asesmen', exam.exam_type_full || '-'],
      ['KKM / KKTP', String(exam.kkm ?? 75)],
      ['Peserta / Rata-rata', `${adjStats.completed_students || 0} Siswa • Rata-rata: ${adjStats.adjusted_avg || 0}`],
      ['Ketuntasan Rapor', `${adjStats.adjusted_passed_count || 0} Tuntas (${adjStats.adjusted_pass_pct || 0}%)`]
    ];
  } else if (rtype === 'analysis') {
    rightRows = [
      ['Jenis Asesmen', exam.exam_type_full || '-'],
      ['KKM / KKTP', String(exam.kkm ?? 75)],
      ['Peserta / Rata-rata', `${analysis.summary?.total_students || students.length} Siswa • Rata-rata: ${analysis.summary?.avg_score || 0}`],
      ['Ketuntasan Kelas', `${analysis.summary?.passed_count || 0} Tuntas (${analysis.summary?.pass_percentage || 0}%) • Rem: ${analysis.summary?.remedial_count || 0}`]
    ];
  } else {
    rightRows = [
      ['Jenis Asesmen', exam.exam_type_full || '-'],
      ['KKM / KKTP', String(exam.kkm ?? 75)],
      ['Bobot Penilaian', `Objektif: ${exam.pg_weight}% • Uraian: ${exam.essay_weight}%`],
      ['Komposisi Soal', `${exam.total_questions} Butir (${qTypes.map((t) => `${t.count} ${t.label}`).join(', ')})`]
    ];
  }

  const metaFont = isPortrait ? 6.6 : 7.4;
  const col1X = marginX + 3;
  const col2X = marginX + contentW * 0.51;
  const lblW = isPortrait ? 24 : 28;
  const maxValW = contentW * 0.47 - lblW - 4;

  leftRows.forEach(([k, v], i) => {
    const ry = y + 4.2 + i * 4.1;
    doc.setFont('helvetica', 'bold');
    doc.setFontSize(metaFont);
    doc.setTextColor(71, 85, 105);
    doc.text(k, col1X, ry);
    doc.text(':', col1X + lblW, ry);
    doc.setTextColor(15, 23, 42);
    doc.setFont('helvetica', i < 2 ? 'bold' : 'normal');
    doc.text(String(v), col1X + lblW + 2.5, ry, { maxWidth: maxValW });
  });

  rightRows.forEach(([k, v], i) => {
    const ry = y + 4.2 + i * 4.1;
    doc.setFont('helvetica', 'bold');
    doc.setFontSize(metaFont);
    doc.setTextColor(71, 85, 105);
    doc.text(k, col2X, ry);
    doc.text(':', col2X + lblW, ry);
    doc.setTextColor(i === 3 && (rtype === 'adjusted' || rtype === 'analysis') ? 4 : 15, i === 3 && (rtype === 'adjusted' || rtype === 'analysis') ? 120 : 23, i === 3 && (rtype === 'adjusted' || rtype === 'analysis') ? 87 : 42);
    doc.setFont('helvetica', i <= 1 ? 'bold' : 'normal');
    doc.text(String(v), col2X + lblW + 2.5, ry, { maxWidth: maxValW });
  });

  return y + metaH + 3;
}

function drawAnalysisChart(doc, qAnalysis, startY, marginX, contentW, isPortrait) {
  const chartBoxH = isPortrait ? 34 : 38;
  doc.setFillColor(255, 255, 255);
  doc.setDrawColor(203, 213, 225);
  doc.setLineWidth(0.25);
  doc.roundedRect(marginX, startY, contentW, chartBoxH, 1.5, 1.5, 'FD');

  doc.setFont('helvetica', 'bold');
  doc.setFontSize(isPortrait ? 6.5 : 7.5);
  doc.setTextColor(30, 41, 59);
  doc.text('VISUAL GRAFIK DAYA SERAP BUTIR SOAL (% SISWA MENJAWAB BENAR)', marginX + 2.5, startY + 4.2);

  // Legend
  const legendX = marginX + contentW - 2.5;
  doc.setFont('helvetica', 'normal');
  doc.setFontSize(isPortrait ? 5.8 : 6.5);
  doc.text('Mudah (>=70%)    Sedang (30-69%)    Sukar (<30%)', legendX, startY + 4.2, { align: 'right' });

  if (!qAnalysis.length) {
    doc.setTextColor(148, 163, 184);
    doc.text('Belum ada data jawaban siswa untuk grafik analisis.', marginX + contentW / 2, startY + 20, { align: 'center' });
    return startY + chartBoxH + 3;
  }

  const plotX = marginX + 7;
  const plotW = contentW - 10;
  const plotTop = startY + 9;
  const plotH = isPortrait ? 16 : 19;
  const baselineY = plotTop + plotH;

  // Baseline
  doc.setDrawColor(30, 41, 59);
  doc.setLineWidth(0.35);
  doc.line(plotX, baselineY, plotX + plotW, baselineY);

  // Reference lines 70% and 30%
  const y70 = baselineY - plotH * 0.7;
  const y30 = baselineY - plotH * 0.3;
  doc.setFontSize(5.2);
  doc.setDrawColor(5, 150, 105);
  doc.setLineWidth(0.15);
  doc.line(plotX, y70, plotX + plotW, y70);
  doc.setTextColor(4, 120, 87);
  doc.text('70%', plotX - 1, y70 + 1, { align: 'right' });

  doc.setDrawColor(244, 63, 94);
  doc.line(plotX, y30, plotX + plotW, y30);
  doc.setTextColor(190, 18, 60);
  doc.text('30%', plotX - 1, y30 + 1, { align: 'right' });

  const n = qAnalysis.length;
  const slotW = plotW / n;
  const barW = Math.max(1.2, slotW * 0.72);
  const labelSize = n > 35 ? 4.3 : (isPortrait ? 4.8 : 5.5);

  qAnalysis.forEach((qa, idx) => {
    const pct = Math.max(0, Math.min(100, Number(qa.difficulty_pct || 0)));
    const barH = Math.max(0.8, (pct / 100) * plotH);
    const bx = plotX + idx * slotW + (slotW - barW) / 2;
    const by = baselineY - barH;
    const cx = plotX + idx * slotW + slotW / 2;

    if (qa.difficulty_category === 'Mudah') {
      doc.setFillColor(16, 185, 129);
    } else if (qa.difficulty_category === 'Sedang') {
      doc.setFillColor(245, 158, 11);
    } else {
      doc.setFillColor(239, 68, 68);
    }
    doc.rect(bx, by, barW, barH, 'F');

    doc.setFont('helvetica', 'bold');
    doc.setFontSize(labelSize);
    doc.setTextColor(51, 65, 85);
    doc.text(`${pct}%`, cx, by - 0.8, { align: 'center' });

    doc.setTextColor(15, 23, 42);
    doc.text(`#${qa.question_number}`, cx, baselineY + 2.6, { align: 'center' });

    doc.setTextColor(17, 94, 89);
    doc.setFontSize(Math.max(4, labelSize - 0.5));
    doc.text(String(qa.chart_key || '-'), cx, baselineY + 5.1, { align: 'center', maxWidth: slotW });
  });

  return startY + chartBoxH + 3;
}

export async function generateBatchExamPdf({
  reports,
  reportTypes,
  schoolProfile,
  paperSize,
  orientation,
  filename,
  onProgress
}) {
  const isF4 = paperSize === 'f4';
  const isPortrait = orientation === 'portrait';

  const doc = new jsPDF({
    orientation,
    unit: 'mm',
    format: isF4 ? [215, 330] : 'a4',
    compress: true
  });

  const pageW = doc.internal.pageSize.getWidth();
  const pageH = doc.internal.pageSize.getHeight();
  const marginX = isPortrait ? 8 : 9;
  const marginTop = 7;
  const marginBottom = 9;
  const contentW = pageW - marginX * 2;

  const logoDataUrl = await prepareLogoDataUrl(schoolProfile);
  const printedDate = new Date().toLocaleDateString('id-ID', {
    day: 'numeric',
    month: 'long',
    year: 'numeric'
  });

  const sheets = [];
  (reports || []).forEach((rep) => {
    (reportTypes || []).forEach((rtype) => {
      sheets.push({ rep, rtype });
    });
  });

  const totalSheets = sheets.length;
  const baseTableFont = isPortrait ? 6.5 : (isF4 ? 7.6 : 7.1);
  const baseCellPad = isPortrait ? 1.2 : 1.5;

  for (let i = 0; i < totalSheets; i++) {
    if (i > 0) {
      doc.addPage();
    }
    if (typeof onProgress === 'function') {
      onProgress(i + 1, totalSheets);
    }
    if (i % 4 === 0) {
      await yieldToUi();
    }

    const { rep, rtype } = sheets[i];
    const exam = rep.exam || {};
    const qTypes = rep.question_types || [];
    const students = rep.students || [];
    const stats = rep.stats || {};
    const adjStats = rep.adjusted_stats || {};
    const analysis = rep.analysis_data || {};
    const qAnalysis = analysis.questions_analysis || [];
    const diffDist = analysis.difficulty_distribution || {};

    let curY = drawKopAndMeta(doc, rep, rtype, schoolProfile, logoDataUrl, marginX, marginTop, contentW, isPortrait);

    if (rtype === 'grade_list') {
      const qCount = Math.max(1, qTypes.length);
      const qColStyles = {};
      const qShare = (contentW * 0.41) / qCount;
      for (let qIdx = 0; qIdx < qCount; qIdx++) {
        qColStyles[4 + qIdx] = { halign: 'center', cellWidth: qShare };
      }

      const head = [
        [
          { content: 'No', rowSpan: 2, styles: { halign: 'center', valign: 'middle' } },
          { content: 'NISN', rowSpan: 2, styles: { halign: 'center', valign: 'middle' } },
          { content: 'Nama Siswa', rowSpan: 2, styles: { halign: 'left', valign: 'middle' } },
          { content: 'L/P', rowSpan: 2, styles: { halign: 'center', valign: 'middle' } },
          { content: 'Capaian Nilai per Bentuk Soal (Poin / Maks)', colSpan: qCount, styles: { halign: 'center', fillColor: [226, 232, 240] } },
          { content: 'TOTAL\nNILAI', rowSpan: 2, styles: { halign: 'center', valign: 'middle', fillColor: [226, 232, 240] } },
          { content: 'Keterangan', rowSpan: 2, styles: { halign: 'center', valign: 'middle' } }
        ],
        qTypes.length
          ? qTypes.map((qt) => ({
              content: `${String(qt.label || '').toUpperCase()}\n(${qt.count} Soal • Maks ${qt.max_score})`,
              styles: { halign: 'center', fillColor: [248, 250, 252], fontSize: Math.max(5.5, baseTableFont - 0.8) }
            }))
          : [{ content: '-', styles: { halign: 'center' } }]
      ];

      const body = students.length
        ? students.map((st, idx) => {
            const typeCells = qTypes.length
              ? qTypes.map((qt) => {
                  const ts = st.type_scores?.[qt.key] || { earned: 0, percentage: 0 };
                  return `${ts.earned}\n(${ts.percentage}%)`;
                })
              : ['-'];
            const statusTxt = (st.status === 'TUNTAS' || st.status === 'TUNTAS (REM)')
              ? 'TUNTAS'
              : (st.status === 'REMEDIAL' ? 'REMEDIAL' : '-');
            return [
              idx + 1,
              st.nisn || '-',
              String(st.name || '-').toUpperCase(),
              st.gender || '-',
              ...typeCells,
              String(st.final_grade ?? '-'),
              statusTxt
            ];
          })
        : [[{ content: 'Tidak ada data siswa pada kelas ini.', colSpan: 6 + qCount, styles: { halign: 'center', fontStyle: 'italic' } }]];

      autoTable(doc, {
        startY: curY,
        margin: { left: marginX, right: marginX, bottom: marginBottom },
        head,
        body,
        theme: 'grid',
        styles: {
          font: 'helvetica',
          fontSize: qCount >= 5 && isPortrait ? 5.8 : baseTableFont,
          cellPadding: baseCellPad,
          lineColor: [51, 65, 85],
          lineWidth: 0.2,
          textColor: [15, 23, 42],
          valign: 'middle'
        },
        headStyles: {
          fillColor: [241, 245, 249],
          textColor: [15, 23, 42],
          fontStyle: 'bold'
        },
        alternateRowStyles: {
          fillColor: [248, 250, 252]
        },
        columnStyles: {
          0: { halign: 'center', cellWidth: contentW * 0.04 },
          1: { halign: 'center', cellWidth: contentW * 0.11 },
          2: { halign: 'left', cellWidth: contentW * 0.23, fontStyle: 'bold' },
          3: { halign: 'center', cellWidth: contentW * 0.04 },
          ...qColStyles,
          [4 + qCount]: { halign: 'center', cellWidth: contentW * 0.08, fontStyle: 'bold', fillColor: [241, 245, 249] },
          [5 + qCount]: { halign: 'center', cellWidth: contentW * 0.09, fontStyle: 'bold' }
        },
        didParseCell(data) {
          if (data.section === 'body' && data.column.index === 5 + qCount) {
            const val = String(data.cell.raw || '');
            if (val === 'TUNTAS') {
              data.cell.styles.textColor = [4, 120, 87];
              data.cell.styles.fillColor = [236, 253, 245];
            } else if (val === 'REMEDIAL') {
              data.cell.styles.textColor = [190, 18, 60];
              data.cell.styles.fillColor = [255, 241, 242];
            }
          }
        }
      });

      const finalY = doc.lastAutoTable?.finalY || curY + 20;
      const sumY = drawSummaryBoxes(doc, [
        { label: 'Total Siswa Peserta', value: `${stats.participated || 0} / ${stats.total || 0} Siswa` },
        { label: 'Tuntas Belajar', value: `${stats.total_passed || 0} Siswa (${stats.pass_percentage || 0}%)`, color: [4, 120, 87] },
        { label: 'Belum Tuntas (Remedial)', value: `${stats.remedial_count || 0} Siswa`, color: [190, 18, 60] },
        { label: 'Rata-rata / Max / Min', value: `${stats.avg_score || 0} / ${stats.max_score || 0} / ${stats.min_score || 0}` }
      ], finalY, marginX, contentW, pageH, marginBottom, isPortrait);
      drawSignatures(doc, exam, schoolProfile, sumY, marginX, contentW, pageH, marginBottom, printedDate, isPortrait);
    } else if (rtype === 'adjusted') {
      const head = [[
        'No', 'NISN', 'Nama Lengkap Siswa', 'L/P', 'Nilai Akhir\n(Rapor)', 'Predikat', 'Status', 'Keterangan'
      ]];

      const body = students.length
        ? students.map((st, idx) => {
            const pred = st.adjusted_has_record
              ? `${st.adjusted_predicate?.pred || '-'} (${st.adjusted_predicate?.label || '-'})`
              : '-';
            const stLbl = !st.adjusted_has_record ? 'BELUM UJIAN' : (st.adjusted_passed ? 'TUNTAS' : 'BELUM TUNTAS');
            const ket = !st.adjusted_has_record
              ? '-'
              : (st.adjusted_passed ? `Memenuhi KKM (${exam.kkm})` : `Di Bawah KKM (${exam.kkm})`);
            return [
              idx + 1,
              st.nisn || '-',
              String(st.name || '-').toUpperCase(),
              st.gender || '-',
              String(st.adjusted_grade ?? '-'),
              pred,
              stLbl,
              ket
            ];
          })
        : [[{ content: 'Tidak ada data siswa.', colSpan: 8, styles: { halign: 'center', fontStyle: 'italic' } }]];

      autoTable(doc, {
        startY: curY,
        margin: { left: marginX, right: marginX, bottom: marginBottom },
        head,
        body,
        theme: 'grid',
        styles: {
          font: 'helvetica',
          fontSize: baseTableFont,
          cellPadding: baseCellPad,
          lineColor: [51, 65, 85],
          lineWidth: 0.2,
          textColor: [15, 23, 42],
          valign: 'middle'
        },
        headStyles: {
          fillColor: [241, 245, 249],
          textColor: [15, 23, 42],
          fontStyle: 'bold',
          halign: 'center'
        },
        alternateRowStyles: {
          fillColor: [248, 250, 252]
        },
        columnStyles: {
          0: { halign: 'center', cellWidth: contentW * 0.045 },
          1: { halign: 'center', cellWidth: contentW * 0.12 },
          2: { halign: 'left', cellWidth: contentW * 0.275, fontStyle: 'bold' },
          3: { halign: 'center', cellWidth: contentW * 0.05 },
          4: { halign: 'center', cellWidth: contentW * 0.11, fontStyle: 'bold', fillColor: [255, 251, 235] },
          5: { halign: 'center', cellWidth: contentW * 0.14 },
          6: { halign: 'center', cellWidth: contentW * 0.11, fontStyle: 'bold' },
          7: { halign: 'left', cellWidth: contentW * 0.15 }
        },
        didParseCell(data) {
          if (data.section === 'body' && data.column.index === 6) {
            const val = String(data.cell.raw || '');
            if (val === 'TUNTAS') {
              data.cell.styles.textColor = [4, 120, 87];
              data.cell.styles.fillColor = [236, 253, 245];
            } else if (val === 'BELUM TUNTAS') {
              data.cell.styles.textColor = [190, 18, 60];
              data.cell.styles.fillColor = [255, 241, 242];
            }
          }
        }
      });

      const finalY = doc.lastAutoTable?.finalY || curY + 20;
      const sumY = drawSummaryBoxes(doc, [
        { label: 'Total Peserta', value: `${adjStats.total_students || 0} Siswa` },
        { label: 'Rata-rata Nilai Jadi', value: String(adjStats.adjusted_avg || 0), color: [17, 94, 89] },
        { label: 'Siswa Tuntas', value: `${adjStats.adjusted_passed_count || 0} Siswa (${adjStats.adjusted_pass_pct || 0}%)`, color: [4, 120, 87] },
        {
          label: 'Siswa Belum Tuntas',
          value: (adjStats.adjusted_rem_count || 0) > 0 ? `${adjStats.adjusted_rem_count} Siswa` : '0 Siswa (Tidak Ada)',
          color: (adjStats.adjusted_rem_count || 0) > 0 ? [190, 18, 60] : [51, 65, 85]
        }
      ], finalY, marginX, contentW, pageH, marginBottom, isPortrait);
      drawSignatures(doc, exam, schoolProfile, sumY, marginX, contentW, pageH, marginBottom, printedDate, isPortrait);
    } else if (rtype === 'analysis') {
      curY = drawAnalysisChart(doc, qAnalysis, curY, marginX, contentW, isPortrait);

      const head = [[
        'No', 'Bentuk Soal', 'Kunci', 'B', 'S', 'Daya Serap', 'Indeks (P)', 'Kesukaran', 'D', 'Kat. Pembeda', 'Rekomendasi'
      ]];

      const body = qAnalysis.length
        ? qAnalysis.map((qa) => {
            const rec = qa.difficulty_index < 0.30
              ? 'Prioritas Remedial'
              : (qa.discrimination_index < 0.20 ? 'Perlu Revisi Butir' : 'Diterima Baik');
            return [
              qa.question_number,
              qa.question_type_label || '-',
              qa.table_key || '-',
              qa.correct_count,
              qa.wrong_count,
              `${qa.difficulty_pct || 0}%`,
              qa.difficulty_index,
              qa.difficulty_category || '-',
              qa.discrimination_index,
              qa.discrimination_category || '-',
              rec
            ];
          })
        : [[{ content: 'Belum ada data analisis butir soal.', colSpan: 11, styles: { halign: 'center', fontStyle: 'italic' } }]];

      autoTable(doc, {
        startY: curY,
        margin: { left: marginX, right: marginX, bottom: marginBottom },
        head,
        body,
        theme: 'grid',
        styles: {
          font: 'helvetica',
          fontSize: isPortrait ? 5.8 : 6.8,
          cellPadding: isPortrait ? 1 : 1.3,
          lineColor: [51, 65, 85],
          lineWidth: 0.2,
          textColor: [15, 23, 42],
          valign: 'middle'
        },
        headStyles: {
          fillColor: [241, 245, 249],
          textColor: [15, 23, 42],
          fontStyle: 'bold',
          halign: 'center'
        },
        columnStyles: {
          0: { halign: 'center', cellWidth: contentW * 0.04, fontStyle: 'bold' },
          1: { halign: 'center', cellWidth: contentW * 0.11 },
          2: { halign: 'center', cellWidth: contentW * 0.10, fontStyle: 'bold', textColor: [17, 94, 89] },
          3: { halign: 'center', cellWidth: contentW * 0.05, fontStyle: 'bold', textColor: [4, 120, 87] },
          4: { halign: 'center', cellWidth: contentW * 0.05, fontStyle: 'bold', textColor: [190, 18, 60] },
          5: { halign: 'center', cellWidth: contentW * 0.08, fontStyle: 'bold' },
          6: { halign: 'center', cellWidth: contentW * 0.075 },
          7: { halign: 'center', cellWidth: contentW * 0.115, fontStyle: 'bold' },
          8: { halign: 'center', cellWidth: contentW * 0.06 },
          9: { halign: 'center', cellWidth: contentW * 0.14 },
          10: { halign: 'left', cellWidth: contentW * 0.18, fontStyle: 'bold' }
        },
        didParseCell(data) {
          if (data.section === 'body' && data.column.index === 7) {
            const v = String(data.cell.raw || '');
            data.cell.styles.textColor = v === 'Mudah' ? [4, 120, 87] : (v === 'Sedang' ? [180, 83, 9] : [190, 18, 60]);
          }
          if (data.section === 'body' && data.column.index === 10) {
            const v = String(data.cell.raw || '');
            data.cell.styles.textColor = v.includes('Remedial') ? [190, 18, 60] : (v.includes('Revisi') ? [180, 83, 9] : [4, 120, 87]);
          }
        }
      });

      const finalY = doc.lastAutoTable?.finalY || curY + 20;
      const sumY = drawSummaryBoxes(doc, [
        { label: 'Kategori Mudah', value: `${diffDist.mudah || 0} Butir (${diffDist.mudah_pct || 0}%)`, color: [4, 120, 87] },
        { label: 'Kategori Sedang', value: `${diffDist.sedang || 0} Butir (${diffDist.sedang_pct || 0}%)`, color: [180, 83, 9] },
        { label: 'Kategori Sukar', value: `${diffDist.sukar || 0} Butir (${diffDist.sukar_pct || 0}%)`, color: [190, 18, 60] }
      ], finalY, marginX, contentW, pageH, marginBottom, isPortrait);
      drawSignatures(doc, exam, schoolProfile, sumY, marginX, contentW, pageH, marginBottom, printedDate, isPortrait);
    } else {
      // 'recap' (Nilai Asli & Remedial)
      const qCount = Math.max(1, qTypes.length);
      const qColStyles = {};
      const qShare = (contentW * 0.31) / qCount;
      for (let qIdx = 0; qIdx < qCount; qIdx++) {
        qColStyles[4 + qIdx] = { halign: 'center', cellWidth: qShare };
      }

      const head = [
        [
          { content: 'No', rowSpan: 2, styles: { halign: 'center', valign: 'middle' } },
          { content: 'NISN', rowSpan: 2, styles: { halign: 'center', valign: 'middle' } },
          { content: 'Nama Siswa', rowSpan: 2, styles: { halign: 'left', valign: 'middle' } },
          { content: 'L/P', rowSpan: 2, styles: { halign: 'center', valign: 'middle' } },
          { content: 'Capaian per Bentuk Soal', colSpan: qCount, styles: { halign: 'center', fillColor: [226, 232, 240] } },
          { content: 'Nilai\nAsli', rowSpan: 2, styles: { halign: 'center', valign: 'middle' } },
          { content: 'Rem.', rowSpan: 2, styles: { halign: 'center', valign: 'middle' } },
          { content: 'Nilai\nAkhir', rowSpan: 2, styles: { halign: 'center', valign: 'middle', fillColor: [226, 232, 240] } },
          { content: 'Keterangan', rowSpan: 2, styles: { halign: 'center', valign: 'middle' } }
        ],
        qTypes.length
          ? qTypes.map((qt) => ({
              content: `${qt.label}\n(${qt.count} • ${qt.max_score})`,
              styles: { halign: 'center', fillColor: [248, 250, 252], fontSize: Math.max(5.2, baseTableFont - 0.9) }
            }))
          : [{ content: '-', styles: { halign: 'center' } }]
      ];

      const body = students.length
        ? students.map((st, idx) => {
            const typeCells = qTypes.length
              ? qTypes.map((qt) => {
                  const ts = st.type_scores?.[qt.key] || { earned: 0, percentage: 0 };
                  return `${ts.earned} (${ts.percentage}%)`;
                })
              : ['-'];
            const orig = (st.has_submitted || st.total_score !== null) ? String(st.total_score ?? 0) : '-';
            const rem = (st.remedial_score !== null && st.remedial_score !== '') ? String(st.remedial_score) : '-';
            return [
              idx + 1,
              st.nisn || '-',
              String(st.name || '-').toUpperCase(),
              st.gender || '-',
              ...typeCells,
              orig,
              rem,
              String(st.final_grade ?? '-'),
              st.status || '-'
            ];
          })
        : [[{ content: 'Tidak ada data siswa.', colSpan: 8 + qCount, styles: { halign: 'center', fontStyle: 'italic' } }]];

      autoTable(doc, {
        startY: curY,
        margin: { left: marginX, right: marginX, bottom: marginBottom },
        head,
        body,
        theme: 'grid',
        styles: {
          font: 'helvetica',
          fontSize: isPortrait ? 5.8 : baseTableFont,
          cellPadding: isPortrait ? 1 : baseCellPad,
          lineColor: [51, 65, 85],
          lineWidth: 0.2,
          textColor: [15, 23, 42],
          valign: 'middle'
        },
        headStyles: {
          fillColor: [241, 245, 249],
          textColor: [15, 23, 42],
          fontStyle: 'bold'
        },
        alternateRowStyles: {
          fillColor: [248, 250, 252]
        },
        columnStyles: {
          0: { halign: 'center', cellWidth: contentW * 0.04 },
          1: { halign: 'center', cellWidth: contentW * 0.10 },
          2: { halign: 'left', cellWidth: contentW * 0.22, fontStyle: 'bold' },
          3: { halign: 'center', cellWidth: contentW * 0.04 },
          ...qColStyles,
          [4 + qCount]: { halign: 'center', cellWidth: contentW * 0.07, fontStyle: 'bold' },
          [5 + qCount]: { halign: 'center', cellWidth: contentW * 0.06, fontStyle: 'bold', textColor: [15, 118, 110] },
          [6 + qCount]: { halign: 'center', cellWidth: contentW * 0.07, fontStyle: 'bold', fillColor: [241, 245, 249] },
          [7 + qCount]: { halign: 'center', cellWidth: contentW * 0.09, fontStyle: 'bold' }
        },
        didParseCell(data) {
          if (data.section === 'body' && data.column.index === 7 + qCount) {
            const v = String(data.cell.raw || '');
            if (v === 'TUNTAS') data.cell.styles.textColor = [4, 120, 87];
            else if (v === 'TUNTAS (REM)') data.cell.styles.textColor = [15, 118, 110];
            else if (v === 'REMEDIAL') data.cell.styles.textColor = [190, 18, 60];
          }
        }
      });

      const finalY = doc.lastAutoTable?.finalY || curY + 20;
      const sumY = drawSummaryBoxes(doc, [
        { label: 'Total Peserta', value: `${stats.participated || 0} / ${stats.total || 0} Siswa` },
        { label: 'Tuntas Belajar', value: `${stats.total_passed || 0} Siswa (${stats.pass_percentage || 0}%)`, color: [4, 120, 87] },
        { label: 'Perlu Remedial', value: `${stats.remedial_count || 0} Siswa`, color: [190, 18, 60] },
        { label: 'Rata-rata / Max / Min', value: `${stats.avg_score || 0} / ${stats.max_score || 0} / ${stats.min_score || 0}` }
      ], finalY, marginX, contentW, pageH, marginBottom, isPortrait);
      drawSignatures(doc, exam, schoolProfile, sumY, marginX, contentW, pageH, marginBottom, printedDate, isPortrait);
    }
  }

  doc.save(filename);
}
