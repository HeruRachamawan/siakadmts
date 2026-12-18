<template>
  <Teleport to="body">
    <div
      v-if="show"
      class="fixed inset-0 bg-slate-900/75 backdrop-blur-sm z-[80] flex items-center justify-center p-2 sm:p-6 overflow-hidden font-inter"
    >
      <div class="bg-white rounded-3xl shadow-2xl w-full max-w-6xl max-h-[94vh] flex flex-col overflow-hidden border border-slate-200">
        <!-- Header -->
        <div class="px-5 sm:px-7 py-4 border-b border-slate-200 bg-gradient-to-r from-emerald-950 via-emerald-900 to-teal-900 text-white flex items-center justify-between gap-3 flex-shrink-0">
          <div class="flex items-center gap-3 min-w-0">
            <div class="w-11 h-11 rounded-2xl bg-white/10 border border-white/20 flex items-center justify-center flex-shrink-0">
              <Layers class="w-5 h-5 text-amber-300" />
            </div>
            <div class="min-w-0">
              <div class="flex items-center gap-2 flex-wrap">
                <h2 class="text-sm sm:text-base font-black uppercase tracking-wider font-lexend truncate">
                  Cetak &amp; Simpan PDF Massal Seluruh Mata Pelajaran
                </h2>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-amber-400 text-slate-950">
                  Khusus Kurikulum
                </span>
              </div>
              <p class="text-[11px] sm:text-xs text-emerald-100/80 mt-0.5">
                Cetak langsung ke printer atau unduh PDF gabungan seluruh mapel sesuai format &amp; ukuran kertas pilihan Anda tanpa klik satu per satu.
              </p>
            </div>
          </div>

          <button
            type="button"
            @click="$emit('update:show', false)"
            class="w-9 h-9 rounded-xl bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition-colors cursor-pointer flex-shrink-0"
            title="Tutup"
          >
            <X class="w-5 h-5" />
          </button>
        </div>

        <!-- Body: 2-Column Configuration -->
        <div class="flex-1 overflow-y-auto p-4 sm:p-6 bg-slate-50/70 grid grid-cols-1 lg:grid-cols-12 gap-5">
          <!-- LEFT COLUMN (7 cols): Filter & Daftar Mata Pelajaran -->
          <div class="lg:col-span-7 flex flex-col bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden min-h-[380px] max-h-[58vh] lg:max-h-none">
            <div class="p-4 border-b border-slate-100 bg-slate-50/80 space-y-3">
              <div class="flex items-center justify-between gap-2 flex-wrap">
                <div>
                  <h3 class="text-xs font-black text-slate-900 uppercase tracking-wider">
                    1. Pilih Mata Pelajaran &amp; Paket Ujian
                  </h3>
                  <p class="text-[11px] text-slate-500">
                    Menampilkan <strong class="text-slate-800">{{ filteredExamsList.length }}</strong> paket • <strong class="text-emerald-700">{{ selectedExamIds.length }}</strong> dipilih
                  </p>
                </div>

                <div class="flex items-center gap-1.5">
                  <button
                    type="button"
                    @click="selectAllFiltered"
                    class="px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold transition-colors cursor-pointer"
                  >
                    Pilih Semua Tampil
                  </button>
                  <button
                    type="button"
                    @click="selectedExamIds = []"
                    class="px-2.5 py-1.5 rounded-lg bg-slate-200 hover:bg-slate-300 text-slate-700 text-[11px] font-bold transition-colors cursor-pointer"
                  >
                    Kosongkan
                  </button>
                </div>
              </div>

              <!-- Quick Filters -->
              <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                <select
                  v-model="filterExamType"
                  class="px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-500 cursor-pointer"
                >
                  <option value="all">Semua Jenis Ujian</option>
                  <option value="sts">ASTS (Tengah Semester)</option>
                  <option value="sas">ASAS (Akhir Semester)</option>
                  <option value="uh">Ulangan Harian (UH)</option>
                  <option value="pat">PAT / ASAT</option>
                  <option value="am">Asesmen Madrasah (AM)</option>
                  <option value="quiz">Kuis / Latihan</option>
                </select>

                <select
                  v-model="filterClassId"
                  class="px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-500 cursor-pointer"
                >
                  <option value="">Semua Kelas / Rombel</option>
                  <option v-for="cls in sortedClasses" :key="cls.id" :value="String(cls.id)">
                    Kelas {{ cls.name }}
                  </option>
                </select>

                <div class="relative">
                  <Search class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                  <input
                    v-model="searchText"
                    type="text"
                    placeholder="Cari mapel / guru..."
                    class="w-full pl-8 pr-3 py-2 rounded-xl border border-slate-200 bg-white text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-500"
                  />
                </div>
              </div>

              <label class="inline-flex items-center gap-2 text-[11px] font-semibold text-slate-600 cursor-pointer select-none">
                <input
                  v-model="onlyWithSubmissions"
                  type="checkbox"
                  class="w-3.5 h-3.5 rounded text-emerald-600 border-slate-300 focus:ring-emerald-500 cursor-pointer"
                />
                <span>Hanya tampilkan paket yang sudah memiliki nilai/jawaban siswa</span>
              </label>
            </div>

            <!-- Checklist List -->
            <div class="flex-1 overflow-y-auto divide-y divide-slate-100 p-2">
              <div
                v-if="filteredExamsList.length === 0"
                class="py-12 text-center text-slate-400 text-xs font-medium italic"
              >
                Tidak ada paket ujian yang sesuai filter saat ini.
              </div>

              <label
                v-for="exam in filteredExamsList"
                :key="exam.id"
                class="flex items-center justify-between gap-3 px-3 py-2.5 rounded-xl hover:bg-emerald-50/50 transition-colors cursor-pointer"
                :class="isExamSelected(exam.id) ? 'bg-emerald-50/70' : ''"
              >
                <div class="flex items-center gap-3 min-w-0">
                  <input
                    type="checkbox"
                    :checked="isExamSelected(exam.id)"
                    @change="toggleExamSelection(exam.id)"
                    class="w-4 h-4 rounded text-emerald-600 border-slate-300 focus:ring-emerald-500 flex-shrink-0 cursor-pointer"
                  />
                  <div class="min-w-0">
                    <div class="flex items-center gap-1.5 flex-wrap">
                      <span class="text-xs font-black text-slate-900 truncate">
                        {{ exam.subject?.name || 'Mapel' }}
                      </span>
                      <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 text-[10px] font-bold border border-slate-200">
                        Kelas {{ exam.class_room?.name || '-' }}
                      </span>
                      <span class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 text-[10px] font-black uppercase border border-indigo-200">
                        {{ formatTypeShort(exam.exam_type) }}
                      </span>
                    </div>
                    <div class="text-[11px] text-slate-500 truncate mt-0.5">
                      {{ exam.title }} &bull; Guru: {{ exam.teacher?.full_name || exam.teacher?.name || '-' }}
                    </div>
                  </div>
                </div>

                <div class="flex items-center gap-2 flex-shrink-0 text-right">
                  <span
                    class="px-2 py-0.5 rounded-full text-[10px] font-bold border"
                    :class="Number(exam.submissions_count || 0) > 0
                      ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                      : 'bg-slate-100 text-slate-500 border-slate-200'"
                  >
                    {{ exam.submissions_count || 0 }} Siswa
                  </span>
                </div>
              </label>
            </div>
          </div>

          <!-- RIGHT COLUMN (5 cols): Pilihan Laporan & Format Kertas Kurikulum -->
          <div class="lg:col-span-5 space-y-4">
            <!-- Step 2: Jenis Dokumen -->
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs space-y-3">
              <div class="flex items-center justify-between gap-2 flex-wrap">
                <h3 class="text-xs font-black text-slate-900 uppercase tracking-wider">
                  2. Pilih Jenis Laporan yang Dicetak
                </h3>
                <button
                  type="button"
                  @click="selectRecommendedReports"
                  class="text-[10px] font-extrabold text-indigo-700 hover:text-indigo-900 underline cursor-pointer"
                >
                  Pilih 3 Laporan Utama
                </button>
              </div>

              <div class="space-y-2">
                <label
                  v-for="opt in reportTypeOptions"
                  :key="opt.key"
                  class="flex items-start gap-3 p-3 rounded-xl border transition-all cursor-pointer"
                  :class="selectedReportTypes.includes(opt.key)
                    ? 'bg-emerald-50/70 border-emerald-300 shadow-2xs'
                    : 'bg-slate-50/60 border-slate-200 hover:border-slate-300'"
                >
                  <input
                    v-model="selectedReportTypes"
                    :value="opt.key"
                    type="checkbox"
                    class="mt-0.5 w-4 h-4 rounded text-emerald-600 border-slate-300 focus:ring-emerald-500 flex-shrink-0 cursor-pointer"
                  />
                  <div class="min-w-0">
                    <div class="text-xs font-black text-slate-900 flex items-center gap-1.5">
                      <span>{{ opt.label }}</span>
                      <span
                        v-if="opt.badge"
                        class="px-1.5 py-0.2 rounded text-[9px] font-black uppercase"
                        :class="opt.badgeClass"
                      >
                        {{ opt.badge }}
                      </span>
                    </div>
                    <p class="text-[11px] text-slate-500 mt-0.5 leading-snug">{{ opt.desc }}</p>
                  </div>
                </label>
              </div>
            </div>

            <!-- Step 3: Pengaturan Kertas & Orientasi Kurikulum -->
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs space-y-3.5">
              <div>
                <h3 class="text-xs font-black text-slate-900 uppercase tracking-wider">
                  3. Atur Ukuran Kertas &amp; Orientasi
                </h3>
                <p class="text-[11px] text-slate-500 mt-0.5">
                  Berlaku untuk menu Cetak Printer maupun menu Simpan File PDF.
                </p>
              </div>

              <!-- Ukuran Kertas -->
              <div class="space-y-1.5">
                <label class="block text-[11px] font-bold text-slate-700">Ukuran Kertas:</label>
                <div class="grid grid-cols-2 gap-2">
                  <button
                    type="button"
                    @click="paperSize = 'a4'"
                    class="p-2.5 rounded-xl border text-left transition-all cursor-pointer"
                    :class="paperSize === 'a4'
                      ? 'bg-emerald-50 border-emerald-500 text-emerald-950 ring-2 ring-emerald-500/30 font-black'
                      : 'bg-slate-50 border-slate-200 text-slate-700 hover:bg-slate-100 font-semibold'"
                  >
                    <div class="text-xs">A4 Standar</div>
                    <div class="text-[10px] text-slate-500 font-normal">210 × 297 mm</div>
                  </button>
                  <button
                    type="button"
                    @click="paperSize = 'f4'"
                    class="p-2.5 rounded-xl border text-left transition-all cursor-pointer"
                    :class="paperSize === 'f4'
                      ? 'bg-indigo-50 border-indigo-500 text-indigo-950 ring-2 ring-indigo-500/30 font-black'
                      : 'bg-slate-50 border-slate-200 text-slate-700 hover:bg-slate-100 font-semibold'"
                  >
                    <div class="text-xs">F4 / Folio</div>
                    <div class="text-[10px] text-slate-500 font-normal">215 × 330 mm</div>
                  </button>
                </div>
              </div>

              <!-- Orientasi -->
              <div class="space-y-1.5">
                <label class="block text-[11px] font-bold text-slate-700">Orientasi Kertas:</label>
                <div class="grid grid-cols-2 gap-2">
                  <button
                    type="button"
                    @click="orientation = 'portrait'"
                    class="p-2.5 rounded-xl border text-left transition-all cursor-pointer"
                    :class="orientation === 'portrait'
                      ? 'bg-emerald-50 border-emerald-500 text-emerald-950 ring-2 ring-emerald-500/30 font-black'
                      : 'bg-slate-50 border-slate-200 text-slate-700 hover:bg-slate-100 font-semibold'"
                  >
                    <div class="text-xs">Potret (Tegak)</div>
                    <div class="text-[10px] text-slate-500 font-normal">Cocok daftar ringkas</div>
                  </button>
                  <button
                    type="button"
                    @click="orientation = 'landscape'"
                    class="p-2.5 rounded-xl border text-left transition-all cursor-pointer"
                    :class="orientation === 'landscape'
                      ? 'bg-indigo-50 border-indigo-500 text-indigo-950 ring-2 ring-indigo-500/30 font-black'
                      : 'bg-slate-50 border-slate-200 text-slate-700 hover:bg-slate-100 font-semibold'"
                  >
                    <div class="text-xs">Lanskap (Mendatar)</div>
                    <div class="text-[10px] text-slate-500 font-normal">Lega untuk grafik &amp; kolom</div>
                  </button>
                </div>
              </div>

              <!-- Ringkasan Estimasi Halaman -->
              <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-[11px] text-amber-950 flex items-start gap-2">
                <Info class="w-4 h-4 text-amber-600 flex-shrink-0 mt-0.5" />
                <div>
                  Total akan memproses <strong>{{ selectedExamIds.length }} paket ujian</strong> &times; <strong>{{ selectedReportTypes.length }} jenis laporan</strong>
                  (<strong>{{ totalEstimatedSheets }} lembar dokumen</strong>) dalam format <strong>{{ paperSize.toUpperCase() }} {{ orientation === 'portrait' ? 'Potret' : 'Lanskap' }}</strong>.
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Footer: Menu Terpisah Cetak Printer vs Simpan File PDF -->
        <div class="px-5 sm:px-7 py-4 bg-white border-t border-slate-200 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 flex-shrink-0">
          <button
            type="button"
            @click="$emit('update:show', false)"
            class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition-colors cursor-pointer"
          >
            Tutup
          </button>

          <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
            <!-- MENU 1 TERPISAH: CETAK LANGSUNG KE PRINTER -->
            <button
              type="button"
              @click="handleBatchPrint"
              :disabled="printingLoading || pdfLoading || selectedExamIds.length === 0 || selectedReportTypes.length === 0"
              class="px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 active:scale-95 disabled:opacity-50 text-white font-bold text-xs transition-all shadow-md flex items-center justify-center gap-2 cursor-pointer disabled:cursor-not-allowed"
            >
              <Loader2 v-if="printingLoading" class="w-4 h-4 animate-spin text-emerald-400" />
              <Printer v-else class="w-4 h-4 text-emerald-400" />
              <span>{{ printingLoading ? (progressLabel || 'Menyiapkan Cetak...') : 'Cetak Semua ke Printer' }}</span>
            </button>

            <!-- MENU 2 TERPISAH: SIMPAN FILE PDF LANGSUNG -->
            <button
              type="button"
              @click="handleBatchDownloadPdf"
              :disabled="printingLoading || pdfLoading || selectedExamIds.length === 0 || selectedReportTypes.length === 0"
              class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 active:scale-95 disabled:opacity-50 text-white font-black text-xs transition-all shadow-md shadow-indigo-600/25 flex items-center justify-center gap-2 cursor-pointer disabled:cursor-not-allowed"
              title="Unduh langsung 1 file PDF gabungan seluruh mata pelajaran sesuai format kertas Kurikulum"
            >
              <Loader2 v-if="pdfLoading" class="w-4 h-4 animate-spin text-white" />
              <FileDown v-else class="w-4 h-4 text-amber-300" />
              <span>
                {{ pdfLoading ? (progressLabel || 'Membuat File PDF...') : `Simpan PDF (${paperSize.toUpperCase()} ${orientation === 'portrait' ? 'Potret' : 'Lanskap'})` }}
              </span>
            </button>
          </div>
        </div>
      </div>
    </div>
  </Teleport>
</template>

<script setup>
import { ref, computed, watch } from 'vue';
import { api } from '../api';
import { useToast } from '../composables/useToast';
import { generateBatchExamPdf } from '../utils/batchExamPdfGenerator';
import {
  Layers,
  X,
  Search,
  Printer,
  FileDown,
  Info,
  Loader2
} from 'lucide-vue-next';

const props = defineProps({
  show: {
    type: Boolean,
    default: false
  },
  exams: {
    type: Array,
    default: () => []
  },
  classes: {
    type: Array,
    default: () => []
  },
  initialExamType: {
    type: String,
    default: 'all'
  },
  initialClassId: {
    type: [String, Number],
    default: ''
  }
});

defineEmits(['update:show']);

const toast = useToast();

const filterExamType = ref('all');
const filterClassId = ref('');
const searchText = ref('');
const onlyWithSubmissions = ref(false);
const selectedExamIds = ref([]);

const selectedReportTypes = ref(['grade_list']);
const paperSize = ref(localStorage.getItem('kurikulum_batch_paper_size') || 'a4');
const orientation = ref(localStorage.getItem('kurikulum_batch_orientation') || 'landscape');

const printingLoading = ref(false);
const pdfLoading = ref(false);
const progressLabel = ref('');

const reportTypeOptions = [
  {
    key: 'grade_list',
    label: 'Daftar Nilai (1 Kolom Nilai Akhir)',
    badge: 'Populer',
    badgeClass: 'bg-indigo-100 text-indigo-800',
    desc: 'Format resmi kurikulum: capaian poin per bentuk soal + nilai akhir tunggal & status KKM.'
  },
  {
    key: 'adjusted',
    label: 'Nilai Jadi (Standar Rapor)',
    badge: 'Bebas Rem',
    badgeClass: 'bg-amber-100 text-amber-800',
    desc: 'Daftar nilai akhir standar rapor dengan predikat A–E (tanpa kolom nilai asli & remedial).'
  },
  {
    key: 'analysis',
    label: 'Analisis Butir Soal & Grafik Daya Serap',
    badge: 'Grafik',
    badgeClass: 'bg-teal-100 text-teal-800',
    desc: 'Grafik batang ketercapaian tiap soal, tingkat kesukaran (P), daya pembeda (D), dan tindak lanjut.'
  },
  {
    key: 'recap',
    label: 'Nilai Asli & Riwayat Remedial',
    badge: 'Arsip',
    badgeClass: 'bg-slate-200 text-slate-700',
    desc: 'Arsip nilai murni sebelum perbaikan, nilai remedial, dan nilai akhir kelas.'
  }
];

watch([paperSize, orientation], ([p, o]) => {
  localStorage.setItem('kurikulum_batch_paper_size', p);
  localStorage.setItem('kurikulum_batch_orientation', o);
});

watch(() => props.show, (opened) => {
  if (!opened) return;
  if (props.initialExamType && ['all', 'sts', 'sas', 'uh', 'pat', 'am', 'quiz'].includes(props.initialExamType)) {
    filterExamType.value = props.initialExamType;
  } else {
    filterExamType.value = 'all';
  }
  filterClassId.value = props.initialClassId ? String(props.initialClassId) : '';
  selectAllFiltered();
});

const sortedClasses = computed(() => {
  return [...(props.classes || [])].sort((a, b) =>
    String(a.name || '').localeCompare(String(b.name || ''), 'id', { numeric: true })
  );
});

const filteredExamsList = computed(() => {
  let list = [...(props.exams || [])];

  if (filterExamType.value && filterExamType.value !== 'all') {
    list = list.filter((e) => e.exam_type === filterExamType.value);
  }
  if (filterClassId.value) {
    list = list.filter((e) => String(e.class_room_id || e.class_room?.id || '') === String(filterClassId.value));
  }
  if (onlyWithSubmissions.value) {
    list = list.filter((e) => Number(e.submissions_count || 0) > 0);
  }
  if (searchText.value.trim()) {
    const q = searchText.value.toLowerCase().trim();
    list = list.filter((e) =>
      String(e.title || '').toLowerCase().includes(q) ||
      String(e.subject?.name || '').toLowerCase().includes(q) ||
      String(e.teacher?.full_name || e.teacher?.name || '').toLowerCase().includes(q) ||
      String(e.class_room?.name || '').toLowerCase().includes(q)
    );
  }

  return list.sort((a, b) => {
    const sCmp = String(a.subject?.name || '').localeCompare(String(b.subject?.name || ''), 'id');
    if (sCmp !== 0) return sCmp;
    return String(a.class_room?.name || '').localeCompare(String(b.class_room?.name || ''), 'id', { numeric: true });
  });
});

const totalEstimatedSheets = computed(() => selectedExamIds.value.length * selectedReportTypes.value.length);

function isExamSelected(id) {
  return selectedExamIds.value.includes(id);
}

function toggleExamSelection(id) {
  if (isExamSelected(id)) {
    selectedExamIds.value = selectedExamIds.value.filter((x) => x !== id);
  } else {
    selectedExamIds.value = [...selectedExamIds.value, id];
  }
}

function selectAllFiltered() {
  selectedExamIds.value = filteredExamsList.value.map((e) => e.id);
}

function selectRecommendedReports() {
  selectedReportTypes.value = ['grade_list', 'adjusted', 'analysis'];
}

function formatTypeShort(t) {
  const map = { sts: 'ASTS', sas: 'ASAS', uh: 'UH', pat: 'PAT', am: 'AM', quiz: 'KUIS' };
  return map[t] || String(t || '').toUpperCase();
}

function buildScopeLabel() {
  const parts = [];
  if (filterExamType.value !== 'all') {
    parts.push(formatTypeShort(filterExamType.value));
  }
  if (filterClassId.value) {
    const cls = sortedClasses.value.find((c) => String(c.id) === String(filterClassId.value));
    if (cls) parts.push(`Kelas_${cls.name}`);
  }
  return parts.length ? parts.join('_') : 'SemuaMapel';
}

function escapeHtml(val) {
  return String(val ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');
}

function buildBatchSheetHtml(rep, rtype, schoolProfile, isPortrait, isLastSheet, printedDate) {
  const exam = rep.exam || {};
  const qTypes = rep.question_types || [];
  const students = rep.students || [];
  const stats = rep.stats || {};
  const adjStats = rep.adjusted_stats || {};
  const analysis = rep.analysis_data || {};
  const qAnalysis = analysis.questions_analysis || [];
  const diffDist = analysis.difficulty_distribution || {};
  const logoSrc = schoolProfile?.app_logo_data_uri || schoolProfile?.app_logo_url || '';

  const titleMap = {
    grade_list: 'LEMBAR ANALISIS CAPAIAN NILAI ASESMEN PER BENTUK SOAL',
    adjusted: 'DAFTAR REKAPITULASI NILAI ASESMEN (NILAI JADI RAPOR)',
    analysis: 'LAPORAN ANALISIS BUTIR SOAL &amp; DAYA SERAP ASESMEN',
    recap: 'REKAPITULASI KOREKSI NILAI ASLI &amp; REMIDIAL ASESMEN'
  };

  let bodyTableHtml = '';
  let summaryHtml = '';

  if (rtype === 'grade_list') {
    const qHeaders = qTypes.length
      ? qTypes.map((qt) => `<th><div style="text-transform:uppercase;">${escapeHtml(qt.label)}</div><div style="font-weight:normal; color:#475569; font-size:0.85em;">(${qt.count} Soal &bull; Maks ${qt.max_score})</div></th>`).join('')
      : '<th>-</th>';

    const rows = students.length
      ? students.map((st, idx) => {
          const cols = qTypes.length
            ? qTypes.map((qt) => {
                const ts = st.type_scores?.[qt.key] || { earned: 0, percentage: 0 };
                return `<td class="tc"><strong>${ts.earned}</strong><div style="color:#64748b; font-size:0.85em;">(${ts.percentage}%)</div></td>`;
              }).join('')
            : '<td class="tc">-</td>';
          const badge = (st.status === 'TUNTAS' || st.status === 'TUNTAS (REM)')
            ? '<span class="badge badge-tuntas">TUNTAS</span>'
            : (st.status === 'REMEDIAL' ? '<span class="badge badge-rem">REMEDIAL</span>' : '<span class="badge badge-idle">-</span>');

          return `
            <tr style="background:${idx % 2 === 1 ? '#f8fafc' : '#fff'};">
              <td class="tc fw-b">${idx + 1}</td>
              <td class="tc mono">${escapeHtml(st.nisn || '-')}</td>
              <td class="tl fw-b upper">${escapeHtml(st.name)}</td>
              <td class="tc fw-b">${escapeHtml(st.gender || '-')}</td>
              ${cols}
              <td class="tc fw-b" style="background:#f1f5f9; font-size:1.1em;">${escapeHtml(st.final_grade)}</td>
              <td class="tc">${badge}</td>
            </tr>`;
        }).join('')
      : `<tr><td colspan="${6 + Math.max(1, qTypes.length)}" class="tc" style="padding:14px; color:#64748b;">Tidak ada data siswa.</td></tr>`;

    bodyTableHtml = `
      <table class="data-table">
        <thead>
          <tr>
            <th rowspan="2" style="width:4%;">No</th>
            <th rowspan="2" style="width:11%;">NISN</th>
            <th rowspan="2" style="width:24%; text-align:left;">Nama Siswa</th>
            <th rowspan="2" style="width:4%;">L/P</th>
            <th colspan="${Math.max(1, qTypes.length)}" style="background:#e2e8f0;">Capaian Nilai per Bentuk Soal (Poin / Maks)</th>
            <th rowspan="2" style="width:8%; background:#e2e8f0;">TOTAL NILAI</th>
            <th rowspan="2" style="width:9%;">Keterangan</th>
          </tr>
          <tr>${qHeaders}</tr>
        </thead>
        <tbody>${rows}</tbody>
      </table>`;

    summaryHtml = `
      <div class="avoid-break">
        <div class="sec-title">REKAPITULASI KETUNTASAN KLASIKAL:</div>
        <table class="summary-table">
          <tr>
            <td><div class="sum-lbl">Total Siswa Peserta</div><div class="sum-val">${stats.participated || 0} / ${stats.total || 0} Siswa</div></td>
            <td><div class="sum-lbl">Tuntas Belajar</div><div class="sum-val" style="color:#047857;">${stats.total_passed || 0} Siswa (${stats.pass_percentage || 0}%)</div></td>
            <td><div class="sum-lbl">Belum Tuntas (Remedial)</div><div class="sum-val" style="color:#be123c;">${stats.remedial_count || 0} Siswa</div></td>
            <td><div class="sum-lbl">Rata-rata / Tertinggi / Terendah</div><div class="sum-val">${stats.avg_score || 0} / ${stats.max_score || 0} / ${stats.min_score || 0}</div></td>
          </tr>
        </table>
      </div>`;
  } else if (rtype === 'adjusted') {
    const rows = students.length
      ? students.map((st, idx) => {
          const pred = st.adjusted_has_record
            ? `<strong>${escapeHtml(st.adjusted_predicate?.pred || '-')}</strong> <span style="color:#475569;">(${escapeHtml(st.adjusted_predicate?.label || '-')})</span>`
            : '-';
          const badge = !st.adjusted_has_record
            ? '<span class="badge badge-idle">BELUM UJIAN</span>'
            : (st.adjusted_passed ? '<span class="badge badge-tuntas">TUNTAS</span>' : '<span class="badge badge-rem">BELUM TUNTAS</span>');
          const ket = !st.adjusted_has_record
            ? '-'
            : (st.adjusted_passed
              ? `<span style="color:#047857; font-weight:bold;">Memenuhi KKM (${exam.kkm})</span>`
              : `<span style="color:#be123c; font-weight:bold;">Di Bawah KKM (${exam.kkm})</span>`);
          return `
            <tr style="background:${idx % 2 === 1 ? '#f8fafc' : '#fff'};">
              <td class="tc fw-b">${idx + 1}</td>
              <td class="tc mono">${escapeHtml(st.nisn || '-')}</td>
              <td class="tl fw-b upper">${escapeHtml(st.name)}</td>
              <td class="tc">${escapeHtml(st.gender || '-')}</td>
              <td class="tc fw-b" style="background:#fffbeb; font-size:1.1em;">${escapeHtml(st.adjusted_grade)}</td>
              <td class="tc">${pred}</td>
              <td class="tc">${badge}</td>
              <td class="tl">${ket}</td>
            </tr>`;
        }).join('')
      : '<tr><td colspan="8" class="tc" style="padding:14px; color:#64748b;">Tidak ada data siswa.</td></tr>';

    bodyTableHtml = `
      <table class="data-table">
        <thead>
          <tr>
            <th style="width:4%;">No</th>
            <th style="width:13%;">NISN</th>
            <th style="text-align:left;">Nama Lengkap Siswa</th>
            <th style="width:5%;">L/P</th>
            <th style="width:13%; background:#fffbeb; color:#78350f;">Nilai Akhir (Rapor)</th>
            <th style="width:15%;">Predikat</th>
            <th style="width:13%;">Status</th>
            <th style="width:18%; text-align:left;">Keterangan</th>
          </tr>
        </thead>
        <tbody>${rows}</tbody>
      </table>`;

    summaryHtml = `
      <div class="avoid-break">
        <div class="sec-title">REKAPITULASI KETERCAPAIAN HASIL BELAJAR:</div>
        <table class="summary-table">
          <tr>
            <td><div class="sum-lbl">Total Peserta</div><div class="sum-val">${adjStats.total_students || 0} Siswa</div></td>
            <td><div class="sum-lbl">Rata-rata Nilai Jadi</div><div class="sum-val" style="color:#115e59;">${adjStats.adjusted_avg || 0}</div></td>
            <td><div class="sum-lbl">Siswa Tuntas</div><div class="sum-val" style="color:#047857;">${adjStats.adjusted_passed_count || 0} Siswa (${adjStats.adjusted_pass_pct || 0}%)</div></td>
            <td><div class="sum-lbl">Siswa Belum Tuntas</div><div class="sum-val" style="color:${(adjStats.adjusted_rem_count || 0) > 0 ? '#be123c' : '#334155'};">${(adjStats.adjusted_rem_count || 0) > 0 ? `${adjStats.adjusted_rem_count} Siswa` : '0 Siswa (Tidak Ada)'}</div></td>
          </tr>
        </table>
      </div>`;
  } else if (rtype === 'analysis') {
    const barsHtml = qAnalysis.length
      ? `<div style="display:flex; align-items:flex-end; gap:2px; height:115px; border-bottom:2px solid #1e293b; padding-top:14px;">
          ${qAnalysis.map((qa) => {
            const pct = Number(qa.difficulty_pct || 0);
            const barColor = qa.difficulty_category === 'Mudah' ? '#10b981' : (qa.difficulty_category === 'Sedang' ? '#f59e0b' : '#ef4444');
            return `
              <div style="flex:1 1 0%; min-width:0; height:100%; display:flex; flex-direction:column; align-items:center; justify-content:flex-end;">
                <span style="font-size:6.5px; font-family:monospace; font-weight:bold; color:#334155; margin-bottom:2px;">${pct}%</span>
                <div style="width:100%; height:${Math.max(4, pct)}%; background:${barColor}; border-radius:2px 2px 0 0;"></div>
              </div>`;
          }).join('')}
        </div>
        <div style="display:flex; gap:2px; margin-top:2px;">
          ${qAnalysis.map((qa) => `
            <div style="flex:1 1 0%; min-width:0; text-align:center; font-size:6.5px; font-weight:bold; line-height:1.1;">
              <div>#${qa.question_number}</div>
              <div style="color:#115e59; font-family:monospace; font-size:6px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">${escapeHtml(qa.chart_key)}</div>
            </div>`).join('')}
        </div>`
      : '<div class="tc" style="padding:14px; color:#64748b;">Belum ada data jawaban siswa untuk grafik analisis.</div>';

    const chartBoxHtml = `
      <div class="chart-box avoid-break">
        <div style="display:flex; justify-content:space-between; align-items:center; font-weight:bold; border-bottom:1px solid #e2e8f0; padding-bottom:4px; margin-bottom:4px; font-size:0.95em;">
          <span>VISUAL GRAFIK KETERCAPAIAN DAYA SERAP BUTIR SOAL (% SISWA MENJAWAB BENAR)</span>
          <span style="font-weight:normal; font-size:0.9em;">
            <span style="display:inline-block; width:8px; height:8px; background:#10b981;"></span> Mudah (&ge;70%) &nbsp;
            <span style="display:inline-block; width:8px; height:8px; background:#f59e0b;"></span> Sedang (30-69%) &nbsp;
            <span style="display:inline-block; width:8px; height:8px; background:#ef4444;"></span> Sukar (&lt;30%)
          </span>
        </div>
        ${barsHtml}
      </div>`;

    const rows = qAnalysis.length
      ? qAnalysis.map((qa) => {
          const catColor = qa.difficulty_category === 'Mudah' ? '#047857' : (qa.difficulty_category === 'Sedang' ? '#b45309' : '#be123c');
          const recHtml = qa.difficulty_index < 0.30
            ? '<span style="color:#be123c;">Prioritas Remedial</span>'
            : (qa.discrimination_index < 0.20 ? '<span style="color:#b45309;">Perlu Revisi Butir</span>' : '<span style="color:#047857;">Diterima Baik</span>');
          return `
            <tr>
              <td class="tc fw-b">${qa.question_number}</td>
              <td class="tc">${escapeHtml(qa.question_type_label)}</td>
              <td class="tc mono fw-b" style="color:#115e59;">${escapeHtml(qa.table_key)}</td>
              <td class="tc fw-b" style="color:#047857;">${qa.correct_count}</td>
              <td class="tc fw-b" style="color:#be123c;">${qa.wrong_count}</td>
              <td class="tc fw-b">${qa.difficulty_pct}%</td>
              <td class="tc mono">${qa.difficulty_index}</td>
              <td class="tc fw-b" style="color:${catColor};">${escapeHtml(qa.difficulty_category)}</td>
              <td class="tc mono">${qa.discrimination_index}</td>
              <td class="tc">${escapeHtml(qa.discrimination_category)}</td>
              <td class="tl fw-b">${recHtml}</td>
            </tr>`;
        }).join('')
      : '<tr><td colspan="11" class="tc" style="padding:14px; color:#64748b;">Belum ada data analisis butir soal.</td></tr>';

    bodyTableHtml = `
      ${chartBoxHtml}
      <table class="data-table">
        <thead>
          <tr>
            <th style="width:4%;">No</th>
            <th style="width:11%;">Bentuk Soal</th>
            <th style="width:10%;">Kunci</th>
            <th style="width:6%;">Benar</th>
            <th style="width:6%;">Salah</th>
            <th style="width:8%;">Daya Serap</th>
            <th style="width:7%;">Indeks (P)</th>
            <th style="width:11%;">Kesukaran</th>
            <th style="width:7%;">Pembeda (D)</th>
            <th style="width:13%;">Kat. Pembeda</th>
            <th style="text-align:left;">Rekomendasi Tindak Lanjut</th>
          </tr>
        </thead>
        <tbody>${rows}</tbody>
      </table>`;

    const hardNote = (diffDist.hard_questions || []).length > 0
      ? `<div style="font-size:0.95em; color:#9f1239; margin-bottom:6px;">* Catatan: Butir soal nomor <strong>${diffDist.hard_questions.map((n) => `#${n}`).join(', ')}</strong> memiliki tingkat kesalahan tinggi (&gt; 70% salah). Diperlukan pendalaman konsep pada remedial klasikal.</div>`
      : '';

    summaryHtml = `
      <div class="avoid-break">
        <div class="sec-title">KESIMPULAN KOMPOSISI &amp; EVALUASI GURU:</div>
        <table class="summary-table">
          <tr>
            <td style="width:33.3%;"><div class="sum-lbl">Kategori Mudah</div><div class="sum-val" style="color:#047857;">${diffDist.mudah || 0} Butir (${diffDist.mudah_pct || 0}%)</div></td>
            <td style="width:33.3%;"><div class="sum-lbl">Kategori Sedang</div><div class="sum-val" style="color:#b45309;">${diffDist.sedang || 0} Butir (${diffDist.sedang_pct || 0}%)</div></td>
            <td style="width:33.4%;"><div class="sum-lbl">Kategori Sukar</div><div class="sum-val" style="color:#be123c;">${diffDist.sukar || 0} Butir (${diffDist.sukar_pct || 0}%)</div></td>
          </tr>
        </table>
        ${hardNote}
      </div>`;
  } else {
    const qHeaders = qTypes.length
      ? qTypes.map((qt) => `<th>${escapeHtml(qt.label)}<div style="font-weight:normal; color:#475569; font-size:0.85em;">(${qt.count} &bull; ${qt.max_score})</div></th>`).join('')
      : '<th>-</th>';

    const rows = students.length
      ? students.map((st, idx) => {
          const cols = qTypes.length
            ? qTypes.map((qt) => {
                const ts = st.type_scores?.[qt.key] || { earned: 0, percentage: 0 };
                return `<td class="tc"><strong>${ts.earned}</strong> (${ts.percentage}%)</td>`;
              }).join('')
            : '<td class="tc">-</td>';
          const origColor = (st.total_score !== null && Number(st.total_score) < Number(exam.kkm)) ? '#be123c' : '#0f172a';
          const origTxt = (st.has_submitted || st.total_score !== null) ? (st.total_score ?? 0) : '-';
          const remTxt = (st.remedial_score !== null && st.remedial_score !== '') ? st.remedial_score : '-';
          const badge = st.status === 'TUNTAS'
            ? '<span class="badge badge-tuntas">TUNTAS</span>'
            : (st.status === 'TUNTAS (REM)' ? '<span class="badge badge-tuntas-rem">TUNTAS (REM)</span>'
              : (st.status === 'REMEDIAL' ? '<span class="badge badge-rem">REMEDIAL</span>' : '<span class="badge badge-idle">-</span>'));

          return `
            <tr style="background:${idx % 2 === 1 ? '#f8fafc' : '#fff'};">
              <td class="tc fw-b">${idx + 1}</td>
              <td class="tc mono">${escapeHtml(st.nisn || '-')}</td>
              <td class="tl fw-b upper">${escapeHtml(st.name)}</td>
              <td class="tc">${escapeHtml(st.gender || '-')}</td>
              ${cols}
              <td class="tc fw-b" style="color:${origColor};">${escapeHtml(origTxt)}</td>
              <td class="tc fw-b" style="color:#0f766e;">${escapeHtml(remTxt)}</td>
              <td class="tc fw-b" style="background:#f1f5f9;">${escapeHtml(st.final_grade)}</td>
              <td class="tc">${badge}</td>
            </tr>`;
        }).join('')
      : `<tr><td colspan="${8 + Math.max(1, qTypes.length)}" class="tc" style="padding:14px; color:#64748b;">Tidak ada data siswa.</td></tr>`;

    bodyTableHtml = `
      <table class="data-table">
        <thead>
          <tr>
            <th rowspan="2" style="width:4%;">No</th>
            <th rowspan="2" style="width:10%;">NISN</th>
            <th rowspan="2" style="width:22%; text-align:left;">Nama Siswa</th>
            <th rowspan="2" style="width:4%;">L/P</th>
            <th colspan="${Math.max(1, qTypes.length)}" style="background:#e2e8f0;">Capaian per Bentuk Soal</th>
            <th rowspan="2" style="width:7%;">Nilai Asli</th>
            <th rowspan="2" style="width:7%;">Remedial</th>
            <th rowspan="2" style="width:7%; background:#e2e8f0;">Nilai Akhir</th>
            <th rowspan="2" style="width:10%;">Keterangan</th>
          </tr>
          <tr>${qHeaders}</tr>
        </thead>
        <tbody>${rows}</tbody>
      </table>`;

    summaryHtml = `
      <div class="avoid-break">
        <div class="sec-title">REKAPITULASI KETUNTASAN KLASIKAL (NILAI ASLI &amp; REMEDIAL):</div>
        <table class="summary-table">
          <tr>
            <td><div class="sum-lbl">Total Peserta</div><div class="sum-val">${stats.participated || 0} / ${stats.total || 0} Siswa</div></td>
            <td><div class="sum-lbl">Tuntas (Murni / Rem)</div><div class="sum-val" style="color:#047857;">${stats.total_passed || 0} Siswa (${stats.pass_percentage || 0}%)</div></td>
            <td><div class="sum-lbl">Perlu Remedial</div><div class="sum-val" style="color:#be123c;">${stats.remedial_count || 0} Siswa</div></td>
            <td><div class="sum-lbl">Rata-rata / Max / Min</div><div class="sum-val">${stats.avg_score || 0} / ${stats.max_score || 0} / ${stats.min_score || 0}</div></td>
          </tr>
        </table>
      </div>`;
  }

  const rightMeta = rtype === 'adjusted'
    ? `<tr><td class="fw-b">Peserta / Rata-rata</td><td>:</td><td class="fw-b">${adjStats.completed_students || 0} Siswa &bull; Rata-rata: ${adjStats.adjusted_avg || 0}</td></tr>
       <tr><td class="fw-b">Ketuntasan Rapor</td><td>:</td><td style="color:#047857; font-weight:bold;">${adjStats.adjusted_passed_count || 0} Tuntas (${adjStats.adjusted_pass_pct || 0}%)</td></tr>`
    : (rtype === 'analysis'
      ? `<tr><td class="fw-b">Peserta / Rata-rata</td><td>:</td><td class="fw-b">${analysis.summary?.total_students || students.length} Siswa &bull; Rata-rata: ${analysis.summary?.avg_score || 0}</td></tr>
         <tr><td class="fw-b">Ketuntasan Kelas</td><td>:</td><td style="color:#047857; font-weight:bold;">${analysis.summary?.passed_count || 0} Tuntas (${analysis.summary?.pass_percentage || 0}%) &bull; Rem: ${analysis.summary?.remedial_count || 0}</td></tr>`
      : `<tr><td class="fw-b">Bobot Penilaian</td><td>:</td><td>Objektif: <strong>${exam.pg_weight}%</strong> &bull; Uraian: <strong>${exam.essay_weight}%</strong></td></tr>
         <tr><td class="fw-b">Komposisi Soal</td><td>:</td><td>${exam.total_questions} Butir (${qTypes.map((t) => `${t.count} ${t.label}`).join(', ')})</td></tr>`);

  const logoSize = isPortrait ? '54px' : '64px';

  return `
    <div class="sheet ${isLastSheet ? '' : 'page-break'}">
      <table class="kop-table">
        <tr>
          <td style="width:${logoSize}; text-align:center;">
            ${logoSrc ? `<img src="${logoSrc}" style="width:${logoSize}; height:${logoSize}; object-fit:contain;" alt="Logo">` : '<div style="width:52px;height:52px;line-height:52px;background:#115e59;color:#fff;font-weight:900;text-align:center;border-radius:6px;">MTS</div>'}
          </td>
          <td style="text-align:center;">
            <div class="kop-foundation">${escapeHtml(schoolProfile?.school_foundation)}</div>
            <div class="kop-school">${escapeHtml(schoolProfile?.school_name)}</div>
            <div class="kop-sub fw-b">${escapeHtml(schoolProfile?.school_tagline)} &bull; Status: ${escapeHtml(schoolProfile?.school_accreditation)}</div>
            <div class="kop-sub">${escapeHtml(schoolProfile?.school_address)}</div>
            <div class="kop-sub mono">Telp: ${escapeHtml(schoolProfile?.school_phone)} &bull; Email: ${escapeHtml(schoolProfile?.school_email)}</div>
          </td>
          <td style="width:${logoSize};">&nbsp;</td>
        </tr>
      </table>
      <div class="kop-divider"></div>

      <div class="doc-title-wrap">
        <div class="doc-title">${titleMap[rtype] || 'DOKUMEN KOREKSI ASESMEN'}</div>
        <div class="doc-subtitle">${escapeHtml(exam.exam_type_full)} &bull; SEMESTER ${escapeHtml(exam.semester_label)} &bull; TAHUN PELAJARAN ${escapeHtml(exam.academic_year_label)}</div>
      </div>

      <table class="meta-box">
        <tr>
          <td style="width:50%;">
            <table class="meta-inner">
              <tr><td style="width:95px;" class="fw-b">Mata Pelajaran</td><td style="width:8px;">:</td><td class="fw-b">${escapeHtml(exam.subject?.name || '-')}</td></tr>
              <tr><td class="fw-b">Kelas / Rombel</td><td>:</td><td class="fw-b">Kelas ${escapeHtml(exam.class_room?.name || '-')}</td></tr>
              <tr><td class="fw-b">Guru Pengampu</td><td>:</td><td>${escapeHtml(exam.teacher?.full_name || exam.teacher?.name || '-')}</td></tr>
              <tr><td class="fw-b">Nama Paket Ujian</td><td>:</td><td class="mono">${escapeHtml(exam.title || '-')}</td></tr>
            </table>
          </td>
          <td style="width:50%;">
            <table class="meta-inner">
              <tr><td style="width:110px;" class="fw-b">Jenis Asesmen</td><td style="width:8px;">:</td><td class="fw-b">${escapeHtml(exam.exam_type_full)}</td></tr>
              <tr><td class="fw-b">KKM / KKTP</td><td>:</td><td><strong style="background:#ecfdf5; color:#065f46; border:1px solid #6ee7b7; padding:0 5px;">${exam.kkm}</strong></td></tr>
              ${rightMeta}
            </table>
          </td>
        </tr>
      </table>

      ${bodyTableHtml}
      ${summaryHtml}

      <table class="sig-table avoid-break">
        <tr>
          <td>
            <div style="visibility:hidden;">Ciomas, ${printedDate}</div>
            <div class="fw-b">Mengetahui,</div>
            <div>Kepala MTs Al - Hasanah</div>
            <div class="sig-space">&nbsp;</div>
            <div class="fw-b" style="text-decoration:underline;">${escapeHtml(schoolProfile?.principal_name || 'Kepala Madrasah')}</div>
          </td>
          <td>
            <div>Ciomas, ${printedDate}</div>
            <div class="fw-b">Guru Pengampu,</div>
            <div>Mata Pelajaran ${escapeHtml(exam.subject?.name || '')}</div>
            <div class="sig-space">&nbsp;</div>
            <div class="fw-b" style="text-decoration:underline;">${escapeHtml(exam.teacher?.full_name || exam.teacher?.name || 'Guru Mata Pelajaran')}</div>
          </td>
        </tr>
      </table>
    </div>
  `;
}

async function fetchBatchReportsChunked(examIds, reportTypes, onProgress) {
  const chunkSize = 12;
  const allReports = [];
  let schoolProfile = null;
  const total = examIds.length;

  for (let start = 0; start < total; start += chunkSize) {
    const chunkIds = examIds.slice(start, start + chunkSize);
    const res = await api.post('/admin/exam-corrections/batch-data', {
      exam_ids: chunkIds,
      report_types: reportTypes,
      include_profile: start === 0
    }, { hideLoading: true, timeout: 60000 });

    const payload = res?.data || res || {};
    if (start === 0 && payload.school_profile) {
      schoolProfile = payload.school_profile;
    }
    if (Array.isArray(payload.reports)) {
      allReports.push(...payload.reports);
    }
    if (typeof onProgress === 'function') {
      onProgress(Math.min(total, start + chunkIds.length), total);
    }
  }

  allReports.sort((a, b) => {
    const sCmp = String(a.exam?.subject?.name || '').localeCompare(String(b.exam?.subject?.name || ''), 'id');
    if (sCmp !== 0) return sCmp;
    return String(a.exam?.class_room?.name || '').localeCompare(String(b.exam?.class_room?.name || ''), 'id', { numeric: true });
  });

  return { schoolProfile: schoolProfile || {}, reports: allReports };
}

function buildPdfFilename() {
  const typeTags = {
    grade_list: 'DaftarNilai',
    adjusted: 'NilaiJadi',
    analysis: 'AnalisisGrafik',
    recap: 'NilaiAsli'
  };
  const typesLabel = selectedReportTypes.value.map((t) => typeTags[t] || t).join('_') || 'Koreksi';
  const paperTag = `${paperSize.value.toUpperCase()}_${orientation.value === 'portrait' ? 'Potret' : 'Lanskap'}`;
  const scopeLabel = buildScopeLabel();
  return `Koreksi_${typesLabel}_${scopeLabel}_${paperTag}.pdf`;
}

async function handleBatchPrint() {
  if (!selectedExamIds.value.length || !selectedReportTypes.value.length) return;

  // Buka popup SECARA SINKRON sebelum async API agar tidak diblokir Chrome/Edge
  const printWindow = window.open('', '_blank', 'width=1240,height=880');
  if (!printWindow) {
    toast.error('Popup diblokir browser. Klik ikon popup di bilah alamat browser lalu izinkan, lalu klik Cetak lagi.');
    return;
  }

  printingLoading.value = true;
  progressLabel.value = `Memuat 0/${selectedExamIds.value.length} paket...`;

  printWindow.document.open();
  printWindow.document.write(`<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>Menyiapkan Cetak Massal...</title><style>body{font-family:sans-serif;display:flex;align-items:center;justify-content:center;min-height:95vh;margin:0;background:#f8fafc;color:#0f172a;} .box{background:#fff;border:1px solid #cbd5e1;border-radius:16px;padding:28px 36px;text-align:center;box-shadow:0 10px 25px rgba(0,0,0,.08);} .ttl{font-weight:800;font-size:16px;margin-bottom:8px;} .sub{font-size:13px;color:#475569;}</style></head><body><div class="box"><div class="ttl">Sedang Menyiapkan Dokumen Cetak Massal...</div><div id="prog" class="sub">Mengambil data ${selectedExamIds.value.length} paket ujian...</div></div></body></html>`);
  printWindow.document.close();

  try {
    const { schoolProfile, reports } = await fetchBatchReportsChunked(
      selectedExamIds.value,
      selectedReportTypes.value,
      (done, total) => {
        progressLabel.value = `Memuat ${done}/${total} paket...`;
        try {
          const el = printWindow.document.getElementById('prog');
          if (el) el.textContent = `Mengambil data ${done} dari ${total} paket ujian...`;
        } catch {
          // ignore if user closed popup
        }
      }
    );

    if (!reports.length) {
      printWindow.close();
      toast.error('Tidak ada data ujian yang ditemukan untuk dicetak.');
      return;
    }

    progressLabel.value = 'Menyusun halaman cetak...';
    const isF4 = paperSize.value === 'f4';
    const isPortrait = orientation.value === 'portrait';
    const pageSizeCss = isPortrait
      ? (isF4 ? '215mm 330mm' : 'A4 portrait')
      : (isF4 ? '330mm 215mm' : 'A4 landscape');
    const pageMarginCss = isPortrait
      ? (isF4 ? '8mm 8mm 9mm 8mm' : '8mm 7mm 9mm 7mm')
      : (isF4 ? '7mm 8mm 8mm 8mm' : '6mm 7mm 7mm 7mm');

    const sheets = [];
    reports.forEach((rep) => {
      selectedReportTypes.value.forEach((rtype) => {
        sheets.push({ rep, rtype });
      });
    });

    const printedDate = new Date().toLocaleDateString('id-ID', {
      day: 'numeric',
      month: 'long',
      year: 'numeric'
    });

    const sheetsHtml = sheets
      .map((s, idx) => buildBatchSheetHtml(s.rep, s.rtype, schoolProfile, isPortrait, idx === sheets.length - 1, printedDate))
      .join('\n');

    const baseFont = isPortrait ? (isF4 ? '8.5px' : '8px') : (isF4 ? '9.5px' : '8.5px');
    const tableFont = isPortrait ? (isF4 ? '8px' : '7.5px') : (isF4 ? '9px' : '8.2px');

    printWindow.document.open();
    printWindow.document.write(`<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Cetak Massal Koreksi Ujian (${paperSize.value.toUpperCase()} ${isPortrait ? 'Potret' : 'Lanskap'})</title>
  <style>
    @page {
      size: ${pageSizeCss};
      margin: ${pageMarginCss};
    }
    * {
      box-sizing: border-box;
      -webkit-print-color-adjust: exact !important;
      print-color-adjust: exact !important;
      color-adjust: exact !important;
    }
    html, body {
      background: #ffffff;
      color: #0f172a;
      margin: 0;
      padding: 0;
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
      font-size: ${baseFont};
      line-height: 1.25;
      width: 100%;
    }
    .page-break {
      page-break-after: always;
      break-after: page;
    }
    .avoid-break {
      page-break-inside: avoid;
      break-inside: avoid;
    }
    table { width: 100%; border-collapse: collapse; }
    .kop-table td { border: none; padding: 0; vertical-align: middle; }
    .kop-foundation { font-size: ${isPortrait ? '9.5px' : '11px'}; font-weight: bold; letter-spacing: 1px; text-transform: uppercase; color: #334155; }
    .kop-school { font-size: ${isPortrait ? '15.5px' : '18px'}; font-weight: 900; text-transform: uppercase; color: #0f172a; margin: 1px 0; }
    .kop-sub { font-size: ${isPortrait ? '8.5px' : '9.5px'}; color: #475569; }
    .kop-divider { border-top: 2px solid #0f172a; border-bottom: 1px solid #0f172a; height: 2px; margin: 5px 0 7px 0; }
    .doc-title-wrap { text-align: center; margin-bottom: 7px; }
    .doc-title { display: inline-block; font-size: ${isPortrait ? '11px' : '13px'}; font-weight: 900; text-transform: uppercase; border-bottom: 1.5px solid #0f172a; padding-bottom: 2px; }
    .doc-subtitle { font-size: ${isPortrait ? '8.5px' : '10px'}; font-weight: bold; text-transform: uppercase; color: #334155; margin-top: 3px; }
    .meta-box { border: 1px solid #cbd5e1; background: #f8fafc; margin-bottom: 7px; }
    .meta-box > tbody > tr > td { border: none; padding: 5px 8px; vertical-align: top; font-size: ${baseFont}; }
    .meta-inner td { border: none; padding: 1.5px 2px; font-size: ${baseFont}; }
    .data-table { margin-bottom: 7px; }
    .data-table thead { display: table-header-group; }
    .data-table tr { page-break-inside: avoid; break-inside: avoid; }
    .data-table th, .data-table td {
      border: 1px solid #334155;
      padding: ${isPortrait ? '2.5px 3px' : '3px 4px'};
      font-size: ${tableFont};
      vertical-align: middle;
      overflow-wrap: break-word;
    }
    .data-table th { background: #f1f5f9; font-weight: 800; text-align: center; }
    .badge { display: inline-block; padding: 1px 5px; border-radius: 3px; font-weight: 800; font-size: ${isPortrait ? '7px' : '8px'}; white-space: nowrap; }
    .badge-tuntas { background: #ecfdf5; color: #047857; border: 1px solid #6ee7b7; }
    .badge-rem { background: #fff1f2; color: #be123c; border: 1px solid #fda4af; }
    .badge-tuntas-rem { background: #f0fdfa; color: #0f766e; border: 1px solid #5eead4; }
    .badge-idle { background: #f8fafc; color: #94a3b8; border: 1px solid #cbd5e1; }
    .sec-title { font-weight: 900; font-size: ${baseFont}; text-transform: uppercase; margin-bottom: 3px; }
    .summary-table { margin-bottom: 10px; }
    .summary-table td { border: 1px solid #cbd5e1; background: #f8fafc; padding: 5px 7px; text-align: center; width: 25%; }
    .sum-lbl { font-size: ${isPortrait ? '7.5px' : '8px'}; color: #64748b; text-transform: uppercase; }
    .sum-val { font-size: ${isPortrait ? '9.5px' : '11px'}; font-weight: 900; color: #0f172a; margin-top: 1px; }
    .sig-table { margin-top: 10px; }
    .sig-table td { border: none; width: 50%; text-align: center; vertical-align: top; font-size: ${baseFont}; }
    .sig-space { height: ${isPortrait ? '38px' : '44px'}; }
    .chart-box { border: 1px solid #cbd5e1; padding: 6px; margin-bottom: 7px; background: #ffffff; }
    .tc { text-align: center; }
    .tl { text-align: left; }
    .fw-b { font-weight: bold; }
    .upper { text-transform: uppercase; }
    .mono { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; }
  </style>
</head>
<body>
  ${sheetsHtml}
</body>
</html>`);
    printWindow.document.close();
    printWindow.focus();
    setTimeout(() => {
      try {
        printWindow.print();
      } catch (e) {
        console.error('Print trigger failed:', e);
      }
    }, 650);
  } catch (err) {
    console.error('Batch print error:', err);
    try { printWindow.close(); } catch {}
    toast.error(err?.response?.data?.message || 'Gagal menyiapkan dokumen cetak massal.');
  } finally {
    printingLoading.value = false;
    progressLabel.value = '';
  }
}

async function handleBatchDownloadPdf() {
  if (!selectedExamIds.value.length || !selectedReportTypes.value.length) return;
  pdfLoading.value = true;
  progressLabel.value = `Memuat 0/${selectedExamIds.value.length} paket...`;
  try {
    const { schoolProfile, reports } = await fetchBatchReportsChunked(
      selectedExamIds.value,
      selectedReportTypes.value,
      (done, total) => {
        progressLabel.value = `Memuat data ${done}/${total}...`;
      }
    );

    if (!reports.length) {
      toast.error('Tidak ada data ujian yang ditemukan untuk dijadikan PDF.');
      return;
    }

    await generateBatchExamPdf({
      reports,
      reportTypes: selectedReportTypes.value,
      schoolProfile,
      paperSize: paperSize.value,
      orientation: orientation.value,
      filename: buildPdfFilename(),
      onProgress: (cur, total) => {
        progressLabel.value = `Menyusun PDF ${cur}/${total}...`;
      }
    });

    toast.success(`File PDF (${paperSize.value.toUpperCase()} ${orientation.value === 'portrait' ? 'Potret' : 'Lanskap'}) berhasil diunduh!`);
  } catch (err) {
    console.error('Batch PDF download error:', err);
    toast.error(err?.response?.data?.message || 'Gagal membuat file PDF gabungan. Coba pilih lebih sedikit paket atau coba lagi.');
  } finally {
    pdfLoading.value = false;
    progressLabel.value = '';
  }
}
</script>
