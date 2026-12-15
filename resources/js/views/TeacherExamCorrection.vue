<template>
  <div class="space-y-6 font-inter pb-12">
    <!-- Header Card -->
    <div class="bg-white rounded-2xl sm:rounded-[2rem] p-3.5 sm:p-6 shadow-sm border border-slate-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
      <div class="flex items-center gap-3">
        <div class="w-11 h-11 bg-emerald-600 rounded-2xl flex items-center justify-center shadow-lg shadow-emerald-500/20 flex-shrink-0">
          <FileCheck2 class="w-6 h-6 text-white" />
        </div>
        <div>
          <h1 class="text-xl font-black text-slate-800 font-lexend uppercase tracking-wider">Koreksi Soal & Analisis Butir Soal</h1>
          <p class="text-xs text-slate-500 mt-0.5 font-medium">Koreksi otomatis instan untuk Pilihan Ganda & Uraian, analisis kesukaran soal, serta sinkronisasi nilai ke rapor.</p>
        </div>
      </div>

      <div class="flex items-center gap-2 flex-wrap">
        <button
          v-if="!showCreateModal && !activeExam"
          @click="openPullGlobalModal"
          class="px-4 py-2.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 font-bold rounded-2xl text-xs transition-all shadow-2xs flex items-center gap-2 cursor-pointer"
        >
          <Download class="w-4 h-4" />
          <span>Tarik dari Bank Soal Global</span>
        </button>
        <button
          v-if="!showCreateModal && !activeExam"
          @click="openCreateModal"
          class="px-5 py-2.5 bg-teal-600 hover:bg-teal-700 text-white font-bold rounded-2xl text-xs transition-all shadow-md shadow-teal-600/20 flex items-center gap-2 cursor-pointer"
        >
          <PlusCircle class="w-4 h-4" />
          <span>Buat Paket Ujian Baru</span>
        </button>
      </div>
    </div>

    <!-- Interactive Assessment Metric Cards (Gaya Card Pengelompokan ASTS & ASAS) -->
    <div v-if="!activeExam" class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
      <!-- 1. Semua Paket -->
      <button
        type="button"
        @click="setExamTypeTab('all')"
        class="p-4 rounded-2xl border text-left transition relative overflow-hidden group shadow-2xs cursor-pointer"
        :class="activeExamTypeTab === 'all'
          ? 'bg-slate-900 text-white border-slate-900 ring-2 ring-emerald-500 shadow-md'
          : 'bg-white hover:bg-slate-50 text-slate-800 border-slate-200/80'"
      >
        <div class="flex items-center justify-between mb-2">
          <span class="text-xs font-bold uppercase tracking-wider" :class="activeExamTypeTab === 'all' ? 'text-slate-300' : 'text-slate-500'">Semua Paket</span>
          <div class="p-2 rounded-xl" :class="activeExamTypeTab === 'all' ? 'bg-white/10 text-emerald-400' : 'bg-slate-100 text-slate-600'">
            <Layers class="w-4 h-4" />
          </div>
        </div>
        <div class="text-2xl sm:text-3xl font-black font-lexend">{{ examTypeCounts.all }}</div>
        <div class="text-[11px] mt-1" :class="activeExamTypeTab === 'all' ? 'text-slate-300' : 'text-slate-400'">Total Seluruh Paket Soal</div>
      </button>

      <!-- 2. ASTS -->
      <button
        type="button"
        @click="setExamTypeTab('sts')"
        class="p-4 rounded-2xl border text-left transition relative overflow-hidden group shadow-2xs cursor-pointer"
        :class="activeExamTypeTab === 'sts'
          ? 'bg-indigo-600 text-white border-indigo-600 ring-2 ring-indigo-300 shadow-md'
          : 'bg-white hover:bg-indigo-50/30 text-slate-800 border-slate-200/80'"
      >
        <div class="flex items-center justify-between gap-2 mb-2">
          <div class="flex items-center gap-1.5 flex-wrap">
            <span class="text-xs font-bold uppercase tracking-wider" :class="activeExamTypeTab === 'sts' ? 'text-indigo-100' : 'text-indigo-600'">Kelompok ASTS</span>
            <span
              v-if="isExamTypeLocked('sts')"
              class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full text-[9px] font-extrabold border"
              :class="activeExamTypeTab === 'sts' ? 'bg-rose-500/90 text-white border-rose-300/60' : 'bg-rose-50 text-rose-700 border-rose-200'"
            >
              <Lock class="w-2.5 h-2.5" /> Dikunci
            </span>
            <span
              v-else
              class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full text-[9px] font-extrabold border"
              :class="activeExamTypeTab === 'sts' ? 'bg-emerald-500/90 text-white border-emerald-300/60' : 'bg-emerald-50 text-emerald-700 border-emerald-200'"
            >
              <Unlock class="w-2.5 h-2.5" /> {{ activeExamType === 'sts' ? 'Dibuka • Aktif' : 'Dibuka' }}
            </span>
          </div>
          <div class="p-2 rounded-xl shrink-0" :class="activeExamTypeTab === 'sts' ? 'bg-white/10 text-white' : 'bg-indigo-50 text-indigo-600'">
            <Lock v-if="isExamTypeLocked('sts')" class="w-4 h-4" />
            <BookOpen v-else class="w-4 h-4" />
          </div>
        </div>
        <div class="text-2xl sm:text-3xl font-black font-lexend">{{ examTypeCounts.sts }}</div>
        <div class="text-[11px] mt-1" :class="activeExamTypeTab === 'sts' ? 'text-indigo-100' : 'text-slate-400'">Sumatif Tengah Semester</div>
      </button>

      <!-- 3. ASAS -->
      <button
        type="button"
        @click="setExamTypeTab('sas')"
        class="p-4 rounded-2xl border text-left transition relative overflow-hidden group shadow-2xs cursor-pointer"
        :class="activeExamTypeTab === 'sas'
          ? 'bg-purple-600 text-white border-purple-600 ring-2 ring-purple-300 shadow-md'
          : 'bg-white hover:bg-purple-50/30 text-slate-800 border-slate-200/80'"
      >
        <div class="flex items-center justify-between gap-2 mb-2">
          <div class="flex items-center gap-1.5 flex-wrap">
            <span class="text-xs font-bold uppercase tracking-wider" :class="activeExamTypeTab === 'sas' ? 'text-purple-100' : 'text-purple-600'">Kelompok ASAS</span>
            <span
              v-if="isExamTypeLocked('sas')"
              class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full text-[9px] font-extrabold border"
              :class="activeExamTypeTab === 'sas' ? 'bg-rose-500/90 text-white border-rose-300/60' : 'bg-rose-50 text-rose-700 border-rose-200'"
            >
              <Lock class="w-2.5 h-2.5" /> Dikunci
            </span>
            <span
              v-else
              class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full text-[9px] font-extrabold border"
              :class="activeExamTypeTab === 'sas' ? 'bg-emerald-500/90 text-white border-emerald-300/60' : 'bg-emerald-50 text-emerald-700 border-emerald-200'"
            >
              <Unlock class="w-2.5 h-2.5" /> {{ activeExamType === 'sas' ? 'Dibuka • Aktif' : 'Dibuka' }}
            </span>
          </div>
          <div class="p-2 rounded-xl shrink-0" :class="activeExamTypeTab === 'sas' ? 'bg-white/10 text-white' : 'bg-purple-50 text-purple-600'">
            <Lock v-if="isExamTypeLocked('sas')" class="w-4 h-4" />
            <Award v-else class="w-4 h-4" />
          </div>
        </div>
        <div class="text-2xl sm:text-3xl font-black font-lexend">{{ examTypeCounts.sas }}</div>
        <div class="text-[11px] mt-1" :class="activeExamTypeTab === 'sas' ? 'text-purple-100' : 'text-slate-400'">Sumatif Akhir Semester</div>
      </button>

      <!-- 4. Formatif / Lainnya -->
      <button
        type="button"
        @click="setExamTypeTab('other')"
        class="p-4 rounded-2xl border text-left transition relative overflow-hidden group shadow-2xs cursor-pointer"
        :class="activeExamTypeTab === 'other'
          ? 'bg-teal-600 text-white border-teal-600 ring-2 ring-teal-300 shadow-md'
          : 'bg-white hover:bg-teal-50/30 text-slate-800 border-slate-200/80'"
      >
        <div class="flex items-center justify-between gap-2 mb-2">
          <div class="flex items-center gap-1.5 flex-wrap">
            <span class="text-xs font-bold uppercase tracking-wider" :class="activeExamTypeTab === 'other' ? 'text-teal-100' : 'text-teal-600'">Formatif / Lainnya</span>
            <span
              v-if="otherTypesLockStatus === 'all'"
              class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full text-[9px] font-extrabold border"
              :class="activeExamTypeTab === 'other' ? 'bg-rose-500/90 text-white border-rose-300/60' : 'bg-rose-50 text-rose-700 border-rose-200'"
            >
              <Lock class="w-2.5 h-2.5" /> Dikunci
            </span>
            <span
              v-else
              class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full text-[9px] font-extrabold border"
              :class="activeExamTypeTab === 'other' ? 'bg-emerald-500/90 text-white border-emerald-300/60' : 'bg-emerald-50 text-emerald-700 border-emerald-200'"
            >
              <Unlock class="w-2.5 h-2.5" /> {{ otherTypesLockStatus === 'partial' ? 'Sebagian Dibuka' : 'Dibuka' }}
            </span>
          </div>
          <div class="p-2 rounded-xl shrink-0" :class="activeExamTypeTab === 'other' ? 'bg-white/10 text-white' : 'bg-teal-50 text-teal-600'">
            <Lock v-if="otherTypesLockStatus === 'all'" class="w-4 h-4" />
            <Calendar v-else class="w-4 h-4" />
          </div>
        </div>
        <div class="text-2xl sm:text-3xl font-black font-lexend">{{ examTypeCounts.other }}</div>
        <div class="text-[11px] mt-1" :class="activeExamTypeTab === 'other' ? 'text-teal-100' : 'text-slate-400'">Formatif, AM & Lainnya</div>
      </button>
    </div>

    <!-- Locked Exam Type Notice for Teachers -->
    <div v-if="!activeExam && lockedExamTypes.length > 0" class="flex items-start gap-2.5 px-4 py-3 rounded-2xl bg-amber-50 border border-amber-200 text-xs text-amber-900">
      <Lock class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" />
      <div>
        <strong>Periode Ujian Terkunci:</strong> Jenis ujian
        <span class="font-bold uppercase">{{ lockedExamTypes.map(t => examTypeLabel(t)).join(', ') }}</span>
        saat ini <strong>dikunci oleh Kurikulum</strong> agar tidak salah memilih paket ujian (paket lama tetap dapat diekspor Excel, namun akses koreksi dinonaktifkan sementara).
        <span v-if="activeExamType" class="ml-1">
          Periode aktif saat ini: <strong class="text-teal-800 uppercase">{{ examTypeLabel(activeExamType) }}</strong>.
        </span>
      </div>
    </div>

    <!-- MAIN VIEW 1: Exam List Table -->
    <div v-if="!activeExam" class="bg-white rounded-2xl sm:rounded-[2rem] p-3.5 sm:p-6 shadow-sm border border-slate-100 space-y-4">
      <!-- Filter Controls -->
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-2 border-b border-slate-100">
        <div class="flex items-center gap-2 flex-wrap">
          <select v-model="filterClass" class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-bold text-slate-700 focus:ring-2 focus:ring-teal-400">
            <option value="">Semua Kelas</option>
            <optgroup v-if="lokalClasses.length > 0" label="📍 Kelompok / Kelas Lokal">
              <option v-for="c in lokalClasses" :key="'filter-l-' + c.id" :value="c.id">
                📍 Kelas {{ c.name }} ({{ c.lokal_students_count || c.students_count || 0 }} Siswa)
              </option>
            </optgroup>
            <optgroup v-if="utamaClasses.length > 0" label="🏫 Rombel Utama (Reguler)">
              <option v-for="c in utamaClasses" :key="'filter-u-' + c.id" :value="c.id">
                🏫 Kelas {{ c.name }} ({{ c.students_count || 0 }} Siswa)
              </option>
            </optgroup>
          </select>

          <select v-model="filterSubject" class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-bold text-slate-700 focus:ring-2 focus:ring-teal-400">
            <option value="">Semua Mata Pelajaran</option>
            <option v-for="s in subjects" :key="s.id" :value="s.id">{{ s.name }}</option>
          </select>

          <select v-model="filterType" class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-bold text-slate-700 focus:ring-2 focus:ring-teal-400">
            <option value="">Semua Jenis Ujian</option>
            <option value="uh">Penilaian Harian (UH)</option>
            <option value="sts">Asesmen Sumatif Tengah Semester (ASTS)</option>
            <option value="sas">Asesmen Sumatif Akhir Semester (ASAS)</option>
            <option value="pat">Penilaian Akhir Tahun (PAT)</option>
            <option value="am">Asesmen Madrasah (AM)</option>
            <option value="quiz">Kuis / Latihan</option>
          </select>

          <select v-model="sortBy" @change="fetchExams" class="bg-teal-50/70 border border-teal-200 rounded-xl px-3 py-2 text-xs font-bold text-teal-800 focus:ring-2 focus:ring-teal-400 shadow-2xs">
            <option value="oldest">🔼 Urut: Terlama Dibuat (Awal)</option>
            <option value="newest">🔽 Urut: Terbaru Dibuat</option>
            <option value="class">🏫 Urut: Berdasarkan Tingkat Kelas</option>
          </select>
        </div>

        <div class="flex items-center gap-3">
          <div class="relative w-full md:w-56">
            <input
              v-model="searchQuery"
              type="text"
              placeholder="Cari judul ujian..."
              class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-9 pr-3 py-2 text-xs font-bold text-slate-700 focus:ring-2 focus:ring-teal-400"
            />
            <Search class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" />
          </div>

          <!-- View Mode Switcher: Grid Kartu vs Tabel -->
          <div class="flex items-center bg-slate-100 p-0.5 rounded-xl border border-slate-200 flex-shrink-0">
            <button
              type="button"
              @click="viewMode = 'grid'"
              :class="viewMode === 'grid' ? 'bg-white text-teal-800 font-bold shadow-2xs' : 'text-slate-600 hover:text-slate-900 font-medium'"
              class="px-2.5 py-1.5 rounded-lg text-xs flex items-center gap-1.5 transition-all cursor-pointer"
              title="Tampilan Grid Kartu Asesmen per Kelas (Modern & Nyaman)"
            >
              <LayoutGrid class="w-3.5 h-3.5" />
              <span class="hidden sm:inline">Grid Kartu</span>
            </button>
            <button
              type="button"
              @click="viewMode = 'table'"
              :class="viewMode === 'table' ? 'bg-white text-teal-800 font-bold shadow-2xs' : 'text-slate-600 hover:text-slate-900 font-medium'"
              class="px-2.5 py-1.5 rounded-lg text-xs flex items-center gap-1.5 transition-all cursor-pointer"
              title="Tampilan Tabel Klasik"
            >
              <List class="w-3.5 h-3.5" />
              <span class="hidden sm:inline">Tabel</span>
            </button>
          </div>
        </div>
      </div>

      <!-- Quick Filter Progres Koreksi (Merah / Kuning / Hijau) -->
      <div class="flex flex-wrap items-center justify-between gap-2 pb-1 text-xs">
        <div class="flex flex-wrap items-center gap-1.5">
          <span class="text-[11px] font-bold text-slate-500 mr-1">Progres Koreksi:</span>
          <button
            type="button"
            @click="correctionStatusFilter = 'all'"
            class="px-3 py-1 rounded-full font-bold border transition cursor-pointer"
            :class="correctionStatusFilter === 'all' ? 'bg-slate-900 text-white border-slate-900' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100'"
          >
            Semua ({{ correctionStatusCounts.total }})
          </button>
          <button
            type="button"
            @click="correctionStatusFilter = 'empty'"
            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full font-bold border transition cursor-pointer"
            :class="correctionStatusFilter === 'empty' ? 'bg-rose-600 text-white border-rose-600' : 'bg-rose-50 text-rose-700 border-rose-200 hover:bg-rose-100'"
          >
            <span class="w-2 h-2 rounded-full" :class="correctionStatusFilter === 'empty' ? 'bg-white' : 'bg-rose-500'"></span>
            Belum Dikoreksi ({{ correctionStatusCounts.empty }})
          </button>
          <button
            type="button"
            @click="correctionStatusFilter = 'partial'"
            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full font-bold border transition cursor-pointer"
            :class="correctionStatusFilter === 'partial' ? 'bg-amber-500 text-white border-amber-500' : 'bg-amber-50 text-amber-800 border-amber-200 hover:bg-amber-100'"
          >
            <span class="w-2 h-2 rounded-full" :class="correctionStatusFilter === 'partial' ? 'bg-white' : 'bg-amber-500'"></span>
            Proses ({{ correctionStatusCounts.partial }})
          </button>
          <button
            type="button"
            @click="correctionStatusFilter = 'done'"
            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full font-bold border transition cursor-pointer"
            :class="correctionStatusFilter === 'done' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-emerald-50 text-emerald-800 border-emerald-200 hover:bg-emerald-100'"
          >
            <span class="w-2 h-2 rounded-full" :class="correctionStatusFilter === 'done' ? 'bg-white' : 'bg-emerald-500'"></span>
            Selesai ({{ correctionStatusCounts.done }})
          </button>
        </div>
        <span class="text-[11px] text-slate-400 font-medium hidden sm:inline">Merah = Belum • Kuning = Proses • Hijau = Selesai</span>
      </div>

      <!-- Quick Filter Tabs per Kelas -->
      <div v-if="classTabs.length > 2" class="flex items-center gap-1.5 overflow-x-auto pb-1 scrollbar-thin">
        <button
          type="button"
          v-for="tab in classTabs"
          :key="'class-tab-' + tab.id"
          @click="selectClassTab(tab)"
          class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all whitespace-nowrap flex items-center gap-1.5 cursor-pointer shadow-2xs"
          :class="String(filterClass) === String(tab.id) ? 'bg-teal-600 text-white shadow-md shadow-teal-600/20' : 'bg-slate-100 hover:bg-slate-200/80 text-slate-600'"
        >
          <span>{{ tab.name }}</span>
          <span
            class="px-1.5 py-0.2 rounded-full text-[10px] font-black"
            :class="String(filterClass) === String(tab.id) ? 'bg-white/20 text-white' : 'bg-white text-slate-600'"
          >
            {{ tab.count }}
          </span>
        </button>
      </div>

      <!-- Empty State -->
      <div v-if="filteredExams.length === 0" class="py-16 text-center">
        <div class="w-14 h-14 rounded-2xl bg-slate-50 text-slate-400 flex items-center justify-center mx-auto mb-3 border border-slate-200">
          <BookOpen class="w-7 h-7 text-slate-400" />
        </div>
        <h3 class="text-sm font-bold text-slate-700">Tidak Ada Paket Ujian</h3>
        <p class="text-xs text-slate-400 mt-1">Tidak ditemukan paket ujian yang cocok dengan kriteria filter.</p>
        <button
          v-if="filterClass || filterSubject || filterType || searchQuery || activeExamTypeTab !== 'all' || correctionStatusFilter !== 'all'"
          type="button"
          @click="resetFilters"
          class="mt-3.5 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold text-teal-700 bg-teal-50 hover:bg-teal-100 border border-teal-200 cursor-pointer transition-colors shadow-2xs"
        >
          <RotateCcw class="w-3.5 h-3.5" />
          <span>Reset Semua Filter</span>
        </button>
      </div>

      <!-- VIEW 1: GRID KARTU BERKELOMPOK PER KELAS (DEFAULT - MODERN & ANTI PUSING) -->
      <div v-else-if="viewMode === 'grid'" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
        <div
          v-for="exam in filteredExams"
          :key="'grid-exam-' + exam.id"
          class="bg-white rounded-2xl border shadow-2xs hover:shadow-md transition-all duration-200 flex flex-col justify-between overflow-hidden group"
          :class="getExamCorrectionState(exam).cardBorderClass"
        >
          <!-- Top Accent Bar (Merah / Kuning / Hijau) -->
          <div
            class="h-1.5 w-full"
            :class="getExamCorrectionState(exam).topBarClass"
          ></div>

          <div class="p-5 flex-1 flex flex-col justify-between space-y-4">
            <!-- Header Badges -->
            <div>
              <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-1.5 flex-wrap">
                  <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold uppercase tracking-wide bg-teal-50 text-teal-700 border border-teal-100">
                    {{ examTypeLabel(exam.exam_type) }}
                  </span>
                  <span v-if="exam.target_grade" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-amber-50 text-amber-800 border border-amber-200">
                    🌐 {{ getExamClassDisplay(exam) }}
                  </span>
                  <span v-else-if="isLokalClassName(exam.class_room?.name)" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-emerald-50 text-emerald-800 border border-emerald-200">
                    📍 Kelas {{ exam.class_room?.name }} (Lokal)
                  </span>
                  <span v-else class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-indigo-50 text-indigo-700 border border-indigo-200">
                    🏫 Kelas {{ exam.class_room?.name || '-' }}
                  </span>
                  <span v-if="exam.source_package_id" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200" title="Terhubung dengan Master Bank Soal">
                    🔗 Bank Soal
                  </span>
                  <span v-if="isExamTypeLocked(exam.exam_type)" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200" title="Jenis ujian dikunci oleh Kurikulum">
                    <Lock class="w-3 h-3" /> Dikunci Kurikulum
                  </span>
                </div>

                <span class="text-[10px] font-mono text-slate-400 font-semibold bg-slate-50 px-2 py-0.5 rounded border border-slate-150">
                  KKM {{ exam.kkm }}
                </span>
              </div>

              <!-- Exam Title & Subject -->
              <div class="mt-3">
                <span class="text-[10px] font-black uppercase tracking-wider text-teal-700 block truncate">
                  {{ exam.subject?.name || 'Mata Pelajaran' }} &bull; Sem {{ exam.semester }}
                </span>
                <h3 class="text-sm font-black text-slate-900 group-hover:text-teal-700 transition-colors line-clamp-2 leading-snug mt-0.5 font-lexend">
                  {{ exam.title }}
                </h3>
              </div>
            </div>

            <!-- Stats & Progress -->
            <div class="pt-3 border-t border-slate-100 space-y-2.5">
              <div class="grid grid-cols-3 gap-2 text-center">
                <div class="p-2 rounded-xl bg-slate-50 border border-slate-100">
                  <span class="text-[9px] font-bold text-slate-400 uppercase tracking-wider block">Soal</span>
                  <span class="text-xs font-black text-slate-800 font-mono">{{ exam.total_questions }}</span>
                </div>
                <div class="p-2 rounded-xl bg-slate-50 border border-slate-100">
                  <span class="text-[9px] font-bold text-slate-400 uppercase tracking-wider block">Siswa Ikut</span>
                  <span class="text-xs font-black font-mono" :class="getExamCorrectionState(exam).textClass">
                    {{ getExamCorrectionState(exam).counterCompact }}
                  </span>
                </div>
                <div class="p-2 rounded-xl bg-slate-50 border border-slate-100">
                  <span class="text-[9px] font-bold text-slate-400 uppercase tracking-wider block">Rata-rata</span>
                  <span class="text-xs font-black font-mono" :class="Number(exam.avg_score) >= Number(exam.kkm) ? 'text-emerald-600' : 'text-amber-600'">
                    {{ exam.avg_score || '0.00' }}
                  </span>
                </div>
              </div>

              <!-- Input Status Badge & Progress Bar -->
              <div class="space-y-1.5">
                <div class="flex items-center justify-between text-[11px] font-semibold">
                  <span class="text-slate-500">Status Koreksi:</span>
                  <span
                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-black border"
                    :class="getExamCorrectionState(exam).badgeClass"
                  >
                    <span class="w-1.5 h-1.5 rounded-full" :class="getExamCorrectionState(exam).dotClass"></span>
                    <span>{{ getExamCorrectionState(exam).label }}</span>
                  </span>
                </div>
                <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
                  <div
                    class="h-full rounded-full transition-all duration-300"
                    :class="getExamCorrectionState(exam).barClass"
                    :style="{ width: (getExamCorrectionState(exam).percent > 0 ? getExamCorrectionState(exam).percent : 4) + '%' }"
                  ></div>
                </div>
              </div>
            </div>
          </div>

          <!-- Card Actions Footer -->
          <div class="px-5 py-3.5 bg-slate-50/80 border-t border-slate-100 flex items-center justify-between gap-2">
            <button
              @click="openExamDetail(exam.id)"
              :disabled="isExamTypeLocked(exam.exam_type)"
              :title="isExamTypeLocked(exam.exam_type) ? 'Jenis ujian dikunci oleh Kurikulum (tidak dapat membuka koreksi)' : 'Buka & Koreksi Ujian'"
              :class="isExamTypeLocked(exam.exam_type)
                ? 'flex-1 py-2 px-3 bg-slate-100 text-slate-400 border border-slate-200 font-bold rounded-xl text-xs flex items-center justify-center gap-1.5 cursor-not-allowed'
                : 'flex-1 py-2 px-3 bg-teal-600 hover:bg-teal-700 text-white font-bold rounded-xl text-xs flex items-center justify-center gap-1.5 transition-all shadow-xs cursor-pointer'"
            >
              <Lock v-if="isExamTypeLocked(exam.exam_type)" class="w-3.5 h-3.5" />
              <Sliders v-else class="w-3.5 h-3.5" />
              <span>{{ isExamTypeLocked(exam.exam_type) ? 'Dikunci Kurikulum' : 'Buka & Koreksi' }}</span>
            </button>

            <button
              v-if="exam.target_grade && exam.package_scope !== 'correction_only' && !isExamTypeLocked(exam.exam_type)"
              @click="openSplitGlobalModal(exam)"
              title="Pecah Paket Global ke Kelas Terpisah (mis. 9A & 9B)"
              class="px-2.5 py-2 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 rounded-xl text-[11px] font-bold transition-colors flex items-center gap-1 cursor-pointer border border-indigo-200 shadow-2xs"
            >
              <Layers class="w-3.5 h-3.5" />
              <span>Pecah</span>
            </button>

            <button
              v-if="!isExamTypeLocked(exam.exam_type)"
              @click="openEditExam(exam)"
              title="Edit Informasi Paket Ujian"
              class="p-2 bg-white hover:bg-amber-50 text-amber-600 rounded-xl text-xs transition-colors flex items-center justify-center cursor-pointer border border-slate-200 shadow-2xs"
            >
              <Pencil class="w-3.5 h-3.5" />
            </button>

            <button
              @click="downloadExcel(exam.id)"
              title="Export Rekap Nilai Excel"
              class="p-2 bg-white hover:bg-slate-100 text-slate-600 rounded-xl text-xs transition-colors flex items-center justify-center cursor-pointer border border-slate-200 shadow-2xs"
            >
              <Download class="w-3.5 h-3.5" />
            </button>

            <button
              v-if="!isExamTypeLocked(exam.exam_type)"
              @click="confirmDelete(exam)"
              title="Hapus Paket Ujian"
              class="p-2 bg-rose-50 hover:bg-rose-100 text-rose-600 rounded-xl text-xs transition-colors flex items-center justify-center cursor-pointer border border-rose-200 shadow-2xs"
            >
              <Trash2 class="w-3.5 h-3.5" />
            </button>
          </div>
        </div>
      </div>

      <!-- VIEW 2: TABEL KLASIK -->
      <div v-else class="overflow-x-auto">
        <table class="w-full text-left text-xs text-slate-600">
          <thead class="bg-slate-50 text-[11px] font-black uppercase tracking-wider text-slate-400 border-b border-slate-100">
            <tr>
              <th class="px-4 py-3.5">Judul & Jenis Ujian</th>
              <th class="px-4 py-3.5">Mapel & Kelas</th>
              <th class="px-4 py-3.5 text-center">Jml Soal</th>
              <th class="px-4 py-3.5 text-center">KKM / Bobot</th>
              <th class="px-4 py-3.5 text-center">Progres Input</th>
              <th class="px-4 py-3.5 text-center">Rata-rata</th>
              <th class="px-4 py-3.5 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr v-for="exam in filteredExams" :key="exam.id" class="hover:bg-slate-50/70 transition-colors">
              <td class="px-4 py-4">
                <div class="font-bold text-slate-800 text-sm font-lexend">{{ exam.title }}</div>
                <div class="flex items-center gap-1.5 mt-0.5">
                  <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold uppercase tracking-wide bg-teal-50 text-teal-700 border border-teal-100">
                    {{ examTypeLabel(exam.exam_type) }}
                  </span>
                  <span class="text-[10px] text-slate-400">Semester {{ exam.semester }}</span>
                </div>
              </td>
              <td class="px-4 py-4">
                <div class="font-bold text-slate-800">{{ exam.subject?.name || '-' }}</div>
                <div class="mt-0.5">
                  <span v-if="exam.target_grade" class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-extrabold bg-amber-50 text-amber-800 border border-amber-200 shadow-2xs">
                    🌐 {{ getExamClassDisplay(exam) }}
                  </span>
                  <span v-else-if="isLokalClassName(exam.class_room?.name)" class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-extrabold bg-teal-50 text-teal-700 border border-teal-200 shadow-2xs">
                    📍 Kelas {{ exam.class_room?.name }} (Lokal)
                  </span>
                  <span v-else class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-extrabold bg-indigo-50 text-indigo-700 border border-indigo-200">
                    🏫 Kelas {{ exam.class_room?.name || '-' }} (Utama)
                  </span>
                </div>
              </td>
              <td class="px-4 py-4 text-center font-bold text-slate-700">
                {{ exam.total_questions }} Soal
              </td>
              <td class="px-4 py-4 text-center">
                <div class="font-bold text-slate-800">KKM: {{ exam.kkm }}</div>
                <div class="text-[10px] text-slate-400">PG {{ exam.pg_weight }}% | Essay {{ exam.essay_weight }}%</div>
              </td>
              <td class="px-4 py-4 text-center">
                <span :class="getExamCorrectionState(exam).badgeClass" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[10px] font-extrabold border">
                  <span class="w-1.5 h-1.5 rounded-full" :class="getExamCorrectionState(exam).dotClass"></span>
                  <span>{{ getExamCorrectionState(exam).tableLabel }}</span>
                </span>
              </td>
              <td class="px-4 py-4 text-center">
                <span class="text-sm font-black font-lexend" :class="exam.avg_score >= exam.kkm ? 'text-emerald-600' : 'text-amber-600'">
                  {{ exam.avg_score || '0.00' }}
                </span>
              </td>
              <td class="px-4 py-4 text-right">
                <div class="flex items-center justify-end gap-1.5">
                  <button
                    @click="openExamDetail(exam.id)"
                    :disabled="isExamTypeLocked(exam.exam_type)"
                    :title="isExamTypeLocked(exam.exam_type) ? 'Jenis ujian dikunci oleh Kurikulum (tidak dapat membuka koreksi)' : 'Buka & Koreksi Ujian'"
                    :class="isExamTypeLocked(exam.exam_type)
                      ? 'px-3 py-1.5 bg-slate-100 text-slate-400 border border-slate-200 font-bold rounded-xl text-xs flex items-center gap-1.5 cursor-not-allowed'
                      : 'px-3 py-1.5 bg-teal-600 hover:bg-teal-700 text-white font-bold rounded-xl text-xs flex items-center gap-1.5 transition-all shadow-sm cursor-pointer'"
                  >
                    <Lock v-if="isExamTypeLocked(exam.exam_type)" class="w-3.5 h-3.5" />
                    <Sliders v-else class="w-3.5 h-3.5" />
                    <span>{{ isExamTypeLocked(exam.exam_type) ? 'Dikunci' : 'Buka & Koreksi' }}</span>
                  </button>

                  <button
                    v-if="exam.target_grade && exam.package_scope !== 'correction_only' && !isExamTypeLocked(exam.exam_type)"
                    @click="openSplitGlobalModal(exam)"
                    title="Pecah Paket Global ke Kelas Terpisah (mis. 9A & 9B)"
                    class="px-2 py-1.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 rounded-xl text-[11px] font-bold flex items-center gap-1 transition-colors cursor-pointer"
                  >
                    <Layers class="w-3.5 h-3.5" />
                    <span>Pecah</span>
                  </button>

                  <button
                    v-if="!isExamTypeLocked(exam.exam_type)"
                    @click="openEditExam(exam)"
                    title="Edit Informasi Paket Ujian"
                    class="p-1.5 bg-amber-50 hover:bg-amber-100 text-amber-600 hover:text-amber-700 border border-amber-200/60 rounded-xl transition-colors cursor-pointer"
                  >
                    <Pencil class="w-4 h-4" />
                  </button>

                  <button
                    @click="downloadExcel(exam.id)"
                    title="Export Rekap Nilai Excel"
                    class="p-1.5 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl transition-colors cursor-pointer"
                  >
                    <Download class="w-4 h-4" />
                  </button>

                  <button
                    v-if="!isExamTypeLocked(exam.exam_type)"
                    @click="confirmDelete(exam)"
                    title="Hapus Paket Ujian"
                    class="p-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 rounded-xl transition-colors cursor-pointer"
                  >
                    <Trash2 class="w-4 h-4" />
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- MAIN VIEW 2: EXAM WORKSPACE (ACTIVE EXAM VIEW) -->
    <div v-if="activeExam" class="space-y-6">
      <!-- Active Exam Header Navigation -->
      <div class="bg-white rounded-2xl sm:rounded-[2rem] p-3.5 sm:p-6 shadow-sm border border-slate-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex items-start sm:items-center gap-3 min-w-0">
          <button
            @click="closeExamDetail"
            class="p-2 sm:p-2.5 rounded-xl sm:rounded-2xl bg-slate-100 hover:bg-slate-200 text-slate-600 transition-colors cursor-pointer flex-shrink-0 mt-0.5 sm:mt-0"
            :title="isFromKurikulumMonitoring ? 'Kembali ke Monitoring Koreksi Kurikulum' : 'Kembali ke Daftar Ujian'"
          >
            <ArrowLeft class="w-4 h-4" />
          </button>
          <div class="min-w-0">
            <div class="flex items-center gap-2 flex-wrap">
              <h2 class="text-base sm:text-lg font-black text-slate-800 font-lexend truncate">{{ activeExam.title }}</h2>
              <span v-if="isKurikulumQuickMode" class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wide bg-indigo-600 text-white shadow-2xs flex-shrink-0">
                Mode Kurikulum
              </span>
              <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wide bg-teal-50 text-teal-700 border border-teal-100 flex-shrink-0">
                {{ examTypeLabel(activeExam.exam_type) }}
              </span>
              <span v-if="isExamTypeLocked(activeExam.exam_type)" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-50 text-rose-700 border border-rose-200 flex-shrink-0">
                <Lock class="w-3 h-3" /> Dikunci Kurikulum
              </span>
            </div>
            <p class="text-xs text-slate-400 font-medium leading-relaxed mt-0.5">
              <span v-if="activeExam.teacher">Guru: <strong>{{ activeExam.teacher?.full_name || activeExam.teacher?.name }}</strong> &bull; </span>Mapel: <strong>{{ activeExam.subject?.name }}</strong> &bull; <strong>{{ getExamClassDisplay(activeExam) }}</strong> &bull; KKM: <strong>{{ activeExam.kkm }}</strong> &bull; {{ activeExam.total_questions }} Soal (PG {{ activeExam.pg_weight }}% | Essay {{ activeExam.essay_weight }}%)
            </p>
          </div>
        </div>

        <!-- Navigation Tabs & Actions -->
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 w-full md:w-auto overflow-hidden">
          <div class="flex items-center gap-1.5 bg-slate-100 p-1 sm:p-1.5 rounded-xl sm:rounded-2xl overflow-x-auto max-w-full touch-pan-x">
            <button
              @click="activeTab = 'keys'"
              :class="activeTab === 'keys' ? 'bg-white text-teal-700 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
              class="px-3.5 py-2 rounded-lg sm:rounded-xl text-xs font-black transition-all cursor-pointer flex items-center gap-1.5 whitespace-nowrap flex-shrink-0"
            >
              <KeyRound class="w-3.5 h-3.5 flex-shrink-0" />
              <span>Kunci & Bobot</span>
            </button>
            <button
              @click="activeTab = 'grading'"
              :class="activeTab === 'grading' ? 'bg-white text-teal-700 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
              class="px-3.5 py-2 rounded-lg sm:rounded-xl text-xs font-black transition-all cursor-pointer flex items-center gap-1.5 whitespace-nowrap flex-shrink-0"
            >
              <CheckSquare class="w-3.5 h-3.5 flex-shrink-0" />
              <span>Koreksi Siswa ({{ activeStudents.length }})</span>
            </button>
            <button
              @click="activeTab = 'adjusted'"
              :class="activeTab === 'adjusted' ? 'bg-white text-amber-700 shadow-sm font-black' : 'text-slate-600 hover:text-slate-900 font-bold'"
              class="px-3.5 py-2 rounded-lg sm:rounded-xl text-xs transition-all cursor-pointer flex items-center gap-1.5 whitespace-nowrap flex-shrink-0 relative"
              title="Pengolahan Nilai Jadi standar rapor bebas remedial"
            >
              <Award class="w-3.5 h-3.5 text-amber-600 flex-shrink-0" />
              <span>Nilai Jadi (Rapor)</span>
              <span class="w-2 h-2 rounded-full bg-amber-500 absolute top-1.5 right-1.5"></span>
            </button>
            <button
              @click="fetchAnalysis"
              :class="activeTab === 'analysis' ? 'bg-white text-teal-700 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
              class="px-3.5 py-2 rounded-lg sm:rounded-xl text-xs font-black transition-all cursor-pointer flex items-center gap-1.5 whitespace-nowrap flex-shrink-0"
            >
              <BarChart2 class="w-3.5 h-3.5 flex-shrink-0" />
              <span>Analisis Butir Soal</span>
            </button>
            <button
              @click="activeTab = 'integration'"
              :class="activeTab === 'integration' ? 'bg-white text-teal-700 shadow-sm' : 'text-slate-600 hover:text-slate-900'"
              class="px-3.5 py-2 rounded-lg sm:rounded-xl text-xs font-black transition-all cursor-pointer flex items-center gap-1.5 whitespace-nowrap flex-shrink-0"
            >
              <Send class="w-3.5 h-3.5 flex-shrink-0" />
              <span>Kirim Nilai & Ekspor</span>
            </button>
          </div>

          <button
            @click="openPrintPreview"
            type="button"
            class="px-3.5 sm:px-4 py-2 sm:py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl sm:rounded-2xl text-xs transition-all shadow-md shadow-emerald-600/20 flex items-center justify-center gap-1.5 cursor-pointer flex-shrink-0 whitespace-nowrap active:scale-95"
            title="Cetak Lembar Rekap Capaian per Bentuk Soal (Konsep 1)"
          >
            <Printer class="w-4 h-4 flex-shrink-0" />
            <span class="hidden sm:inline">Cetak Rekap (Print/PDF)</span>
            <span class="sm:hidden">Cetak Rekap</span>
          </button>
        </div>
      </div>

      <!-- SUB-TAB 1: KUNCI JAWABAN & BOBOT -->
      <div v-if="activeTab === 'keys'" class="bg-white rounded-2xl sm:rounded-[2rem] p-3.5 sm:p-6 shadow-sm border border-slate-100 space-y-6">
        <!-- Quick String Input Bar -->
        <div class="bg-slate-50 rounded-2xl p-5 border border-slate-200/80 space-y-3">
          <div class="flex flex-col md:flex-row md:items-center justify-between gap-2">
            <div>
              <label class="block text-xs font-black text-slate-800 uppercase tracking-wider">⚡ Input Kunci Jawaban Cepat (Deret Huruf PG Biasa)</label>
              <p class="text-xs text-slate-500 font-medium">Ketik atau paste deretan kunci jawaban pilihan ganda sekaligus (misal: <code class="bg-white px-1.5 py-0.5 rounded border border-slate-200 text-teal-700 font-mono font-bold">ABCDABCDAB...</code>). Soal kompleks/uraian tidak akan terpengaruh.</p>
            </div>
            <div class="flex items-center gap-2 flex-wrap">
              <button
                v-if="quickKeyInput.length > 0"
                type="button"
                @click="copyQuickKeysToClipboard"
                class="px-3 py-1 bg-teal-50 hover:bg-teal-100 text-teal-700 border border-teal-200 rounded-xl text-xs font-bold transition-all flex items-center gap-1 cursor-pointer"
                title="Salin deretan kunci PG bersih ke clipboard"
              >
                <Copy class="w-3.5 h-3.5" />
                <span>Salin Kunci PG</span>
              </button>
              <span class="text-xs font-mono font-bold px-3 py-1 rounded-xl bg-white border border-slate-200 text-teal-700">
                {{ quickKeyInput.length }} / {{ pgBiasaQuestionsCount }} Karakter PG Biasa
              </span>
            </div>
          </div>

          <div class="flex items-center gap-2">
            <input
              v-model="quickKeyInput"
              type="text"
              :maxlength="pgBiasaQuestionsCount"
              :placeholder="pgBiasaQuestionsCount > 0 ? 'Contoh: ABCDEABCDA...' : 'Tidak ada butir soal PG biasa'"
              :disabled="pgBiasaQuestionsCount === 0"
              class="w-full bg-white border border-slate-300 rounded-xl px-4 py-2.5 text-sm font-mono font-bold text-slate-800 tracking-widest focus:ring-2 focus:ring-teal-400 uppercase disabled:opacity-50"
              @input="onQuickKeyInput"
            />
            <button
              @click="applyQuickKeys"
              :disabled="pgBiasaQuestionsCount === 0 || quickKeyInput.length === 0"
              class="px-6 py-2.5 bg-teal-600 hover:bg-teal-700 text-white font-bold rounded-xl text-xs flex-shrink-0 transition-all shadow-sm cursor-pointer disabled:opacity-50"
            >
              Terapkan ke PG
            </button>
          </div>
        </div>

        <!-- Format & Question Types Info Bar (Menampilkan Format yang Dipilih Guru Sebelumnya) -->
        <div class="p-4 bg-white border border-slate-200/90 rounded-2xl shadow-xs space-y-3">
          <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 flex-wrap">
              <span class="text-xs font-black text-slate-800 uppercase tracking-wider flex items-center gap-1.5">
                <CheckCircle2 class="w-4 h-4 text-teal-600" />
                <span>Format Soal Terpilih:</span>
              </span>
              <!-- Active types badges with counts according to teacher's creation -->
              <div class="flex items-center gap-1.5 flex-wrap">
                <span v-if="questionTypeSummary.pg > 0" class="px-2.5 py-1 rounded-xl bg-teal-50 text-teal-800 border border-teal-200 text-xs font-black flex items-center gap-1">
                  <span class="w-2 h-2 rounded-full bg-teal-500"></span>
                  {{ questionTypeSummary.pg }} PG Biasa
                </span>
                <span v-if="questionTypeSummary.pg_complex > 0" class="px-2.5 py-1 rounded-xl bg-purple-50 text-purple-800 border border-purple-200 text-xs font-black flex items-center gap-1">
                  <span class="w-2 h-2 rounded-full bg-purple-500"></span>
                  {{ questionTypeSummary.pg_complex }} PG Kompleks
                </span>
                <span v-if="questionTypeSummary.true_false > 0" class="px-2.5 py-1 rounded-xl bg-sky-50 text-sky-800 border border-sky-200 text-xs font-black flex items-center gap-1">
                  <span class="w-2 h-2 rounded-full bg-sky-500"></span>
                  {{ questionTypeSummary.true_false }} Benar/Salah
                </span>
                <span v-if="questionTypeSummary.agree_disagree > 0" class="px-2.5 py-1 rounded-xl bg-indigo-50 text-indigo-800 border border-indigo-200 text-xs font-black flex items-center gap-1">
                  <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
                  {{ questionTypeSummary.agree_disagree }} Setuju/Tdk
                </span>
                <span v-if="questionTypeSummary.matching > 0" class="px-2.5 py-1 rounded-xl bg-emerald-50 text-emerald-800 border border-emerald-200 text-xs font-black flex items-center gap-1">
                  <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                  {{ questionTypeSummary.matching }} Menjodohkan
                </span>
                <span v-if="questionTypeSummary.short_answer > 0" class="px-2.5 py-1 rounded-xl bg-blue-50 text-blue-800 border border-blue-200 text-xs font-black flex items-center gap-1">
                  <span class="w-2 h-2 rounded-full bg-blue-500"></span>
                  {{ questionTypeSummary.short_answer }} Isian Singkat
                </span>
                <span v-if="questionTypeSummary.essay > 0" class="px-2.5 py-1 rounded-xl bg-amber-50 text-amber-800 border border-amber-200 text-xs font-black flex items-center gap-1">
                  <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                  {{ questionTypeSummary.essay }} Uraian / Essay
                </span>
              </div>
            </div>

            <!-- Total and weights pill -->
            <div class="text-xs font-bold text-slate-600 flex items-center gap-2 flex-wrap">
              <span class="px-2.5 py-1 rounded-xl bg-teal-100/80 text-teal-800 font-black">
                {{ pgQuestionsCount }} Butir Objektif ({{ activeExam?.pg_weight ?? 70 }}%)
              </span>
              <span class="px-2.5 py-1 rounded-xl bg-amber-100/80 text-amber-800 font-black">
                {{ essayQuestionsCount }} Butir Uraian ({{ activeExam?.essay_weight ?? 30 }}%)
              </span>
              <button
                type="button"
                @click="syncExistingExamWeightsToPoints"
                :disabled="syncingWeights"
                class="px-2.5 py-1 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px] transition-all cursor-pointer shadow-2xs disabled:opacity-50"
                title="Hitung ulang rasio Bobot Objektif & Uraian otomatis sesuai jumlah poin per butir soal"
              >
                {{ syncingWeights ? 'Menyesuaikan...' : '⚡ Sesuaikan Bobot ke Poin Soal' }}
              </button>
            </div>
          </div>

          <!-- Secondary/Optional: Opsi Reset Cepat (Tidak Mencolok) -->
          <div class="pt-2 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
            <span class="text-slate-400 font-medium">
              💡 Butir soal di bawah sudah otomatis tersusun sesuai pilihan saat pembuatan ujian. Guru dapat mengubah tipe nomor tertentu lewat dropdown atau tombol di bawah:
            </span>
            <div class="flex items-center gap-1.5 flex-wrap">
              <button
                type="button"
                @click="setAllQuestionType('pg')"
                class="px-2 py-1 text-[10px] font-bold rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-600 transition-colors cursor-pointer"
                title="Reset seluruh nomor soal menjadi PG Biasa"
              >
                Reset Semua ke PG ({{ activeQuestions.length }})
              </button>
              <button
                v-if="activeQuestions.length >= 6"
                type="button"
                @click="setSplitFormat(activeQuestions.length - 5, 5)"
                class="px-2 py-1 text-[10px] font-bold rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-600 transition-colors cursor-pointer"
                title="Format cepat: PG + 5 Uraian"
              >
                Set PG + 5 Uraian
              </button>
            </div>
          </div>
        </div>

        <!-- Interactive Question Cards Grid -->
        <div class="space-y-3">
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
              <h3 class="text-xs font-black text-slate-800 uppercase tracking-wider">Kisi-kisi Butir Soal & Kunci Jawaban ({{ activeQuestions.length }} Nomor)</h3>
              <span class="text-xs text-slate-400 font-medium">Ubah tipe tiap nomor dengan dropdown, tambah butir soal baru (+), atau hapus nomor yang tidak digunakan (🗑️).</span>
            </div>
            <div class="flex items-center gap-2">
              <div class="relative">
                <button
                  type="button"
                  @click="showAddQuestionMenu = !showAddQuestionMenu"
                  class="px-3 py-1.5 text-xs font-bold rounded-xl bg-teal-600 hover:bg-teal-700 text-white flex items-center gap-1.5 shadow-sm transition-all cursor-pointer"
                >
                  <PlusCircle class="w-3.5 h-3.5" />
                  Tambah Butir Soal (+)
                </button>
                <div
                  v-if="showAddQuestionMenu"
                  class="absolute right-0 mt-1.5 w-52 bg-white border border-slate-200 rounded-2xl shadow-xl z-30 py-1.5 text-xs"
                >
                  <div class="px-3 py-1 text-[10px] font-black text-slate-400 uppercase tracking-wider border-b border-slate-100">Pilih Bentuk Soal:</div>
                  <button type="button" @click="addQuestion('pg')" class="w-full text-left px-3 py-1.5 hover:bg-teal-50 text-slate-700 font-bold flex items-center justify-between cursor-pointer">
                    <span>1. Pilihan Ganda (PG)</span>
                    <span class="text-[10px] px-1.5 py-0.5 bg-teal-100 text-teal-800 rounded font-mono font-bold">+1</span>
                  </button>
                  <button type="button" @click="addQuestion('pg_complex')" class="w-full text-left px-3 py-1.5 hover:bg-purple-50 text-slate-700 font-bold flex items-center justify-between cursor-pointer">
                    <span>2. PG Kompleks</span>
                    <span class="text-[10px] px-1.5 py-0.5 bg-purple-100 text-purple-800 rounded font-mono font-bold">+1</span>
                  </button>
                  <button type="button" @click="addQuestion('true_false')" class="w-full text-left px-3 py-1.5 hover:bg-sky-50 text-slate-700 font-bold flex items-center justify-between cursor-pointer">
                    <span>3. Benar / Salah</span>
                    <span class="text-[10px] px-1.5 py-0.5 bg-sky-100 text-sky-800 rounded font-mono font-bold">+1</span>
                  </button>
                  <button type="button" @click="addQuestion('agree_disagree')" class="w-full text-left px-3 py-1.5 hover:bg-indigo-50 text-slate-700 font-bold flex items-center justify-between cursor-pointer">
                    <span>4. Setuju / Tdk</span>
                    <span class="text-[10px] px-1.5 py-0.5 bg-indigo-100 text-indigo-800 rounded font-mono font-bold">+1</span>
                  </button>
                  <button type="button" @click="addQuestion('matching')" class="w-full text-left px-3 py-1.5 hover:bg-emerald-50 text-slate-700 font-bold flex items-center justify-between cursor-pointer">
                    <span>5. Menjodohkan</span>
                    <span class="text-[10px] px-1.5 py-0.5 bg-emerald-100 text-emerald-800 rounded font-mono font-bold">+1</span>
                  </button>
                  <button type="button" @click="addQuestion('short_answer')" class="w-full text-left px-3 py-1.5 hover:bg-blue-50 text-slate-700 font-bold flex items-center justify-between cursor-pointer">
                    <span>6. Isian Singkat</span>
                    <span class="text-[10px] px-1.5 py-0.5 bg-blue-100 text-blue-800 rounded font-mono font-bold">+1</span>
                  </button>
                  <button type="button" @click="addQuestion('essay')" class="w-full text-left px-3 py-1.5 hover:bg-amber-50 text-slate-700 font-bold flex items-center justify-between cursor-pointer">
                    <span>7. Uraian / Essay</span>
                    <span class="text-[10px] px-1.5 py-0.5 bg-amber-100 text-amber-800 rounded font-mono font-bold">+1</span>
                  </button>
                </div>
              </div>
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5 xl:grid-cols-6 gap-3">
            <div
              v-for="q in activeQuestions"
              :key="q.id || q.question_number"
              class="p-3 rounded-2xl border transition-all text-center space-y-2.5 shadow-2xs relative group"
              :class="[
                q.question_type === 'essay' ? 'bg-amber-50/40 border-amber-200' :
                q.question_type === 'pg_complex' ? 'bg-purple-50/40 border-purple-200' :
                q.question_type === 'true_false' ? 'bg-sky-50/40 border-sky-200' :
                q.question_type === 'agree_disagree' ? 'bg-indigo-50/40 border-indigo-200' :
                q.question_type === 'matching' ? 'bg-emerald-50/40 border-emerald-200' :
                q.question_type === 'short_answer' ? 'bg-blue-50/40 border-blue-200' :
                (q.correct_answer ? 'bg-teal-50/60 border-teal-200' : 'bg-slate-50 border-slate-200')
              ]"
            >
              <!-- Card Header: Question Number, Type Selector & Delete Button -->
              <div class="flex items-center justify-between gap-1">
                <span class="text-xs font-black font-lexend text-slate-800">No. {{ q.question_number }}</span>
                <div class="flex items-center gap-1">
                  <select
                    v-model="q.question_type"
                    @change="onQuestionTypeChange(q)"
                    class="text-[9px] font-extrabold px-1.5 py-0.5 rounded-lg border border-slate-200 bg-white text-slate-700 cursor-pointer focus:ring-1 focus:ring-teal-400"
                  >
                    <option value="pg">PG Biasa</option>
                    <option value="pg_complex">PG Kompleks</option>
                    <option value="true_false">Benar/Salah (B/S)</option>
                    <option value="agree_disagree">Setuju/Tdk (S/TS)</option>
                    <option value="matching">Menjodohkan</option>
                    <option value="short_answer">Isian Singkat</option>
                    <option value="essay">Uraian / Essay</option>
                  </select>
                  <button
                    type="button"
                    @click="removeQuestion(q.question_number)"
                    title="Hapus butir soal nomor ini"
                    class="w-5 h-5 flex items-center justify-center rounded-md text-slate-300 hover:text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer"
                  >
                    <Trash2 class="w-3 h-3" />
                  </button>
                </div>
              </div>

              <!-- 1. PG Biasa (A, B, C, D) -->
              <div v-if="q.question_type === 'pg'" class="grid grid-cols-4 gap-1">
                <button
                  v-for="opt in ['A', 'B', 'C', 'D']"
                  :key="opt"
                  type="button"
                  @click="q.correct_answer = opt"
                  :class="q.correct_answer === opt ? 'bg-teal-600 text-white shadow-sm font-black' : 'bg-white text-slate-600 hover:bg-slate-100 font-bold border border-slate-200'"
                  class="h-7 text-xs rounded-lg transition-all cursor-pointer"
                >
                  {{ opt }}
                </button>
              </div>

              <!-- 2. PG Kompleks (Multi-Select A, B, C, D) -->
              <div v-else-if="q.question_type === 'pg_complex'" class="space-y-1">
                <div class="grid grid-cols-4 gap-1">
                  <button
                    v-for="opt in ['A', 'B', 'C', 'D']"
                    :key="opt"
                    type="button"
                    @click="toggleComplexOption(q, opt)"
                    :class="isComplexOptionSelected(q, opt) ? 'bg-purple-600 text-white shadow-sm font-black' : 'bg-white text-slate-600 hover:bg-slate-100 font-bold border border-slate-200'"
                    class="h-7 text-xs rounded-lg transition-all cursor-pointer"
                  >
                    {{ opt }}
                  </button>
                </div>
                <div class="text-[9px] font-mono font-bold text-purple-700 truncate" title="Kunci Terpilih">
                  Kunci: {{ q.correct_answer || '(Pilih min 1)' }}
                </div>
              </div>

              <!-- 3. Benar / Salah (B / S) -->
              <div v-else-if="q.question_type === 'true_false'" class="grid grid-cols-2 gap-1">
                <button
                  type="button"
                  @click="q.correct_answer = 'B'"
                  :class="q.correct_answer === 'B' ? 'bg-sky-600 text-white shadow-sm font-black' : 'bg-white text-slate-600 hover:bg-slate-100 font-bold border border-slate-200'"
                  class="h-7 text-[10px] rounded-lg transition-all cursor-pointer"
                >
                  B (Benar)
                </button>
                <button
                  type="button"
                  @click="q.correct_answer = 'S'"
                  :class="q.correct_answer === 'S' ? 'bg-sky-600 text-white shadow-sm font-black' : 'bg-white text-slate-600 hover:bg-slate-100 font-bold border border-slate-200'"
                  class="h-7 text-[10px] rounded-lg transition-all cursor-pointer"
                >
                  S (Salah)
                </button>
              </div>

              <!-- 4. Setuju / Tidak Setuju (S / TS) -->
              <div v-else-if="q.question_type === 'agree_disagree'" class="grid grid-cols-2 gap-1">
                <button
                  type="button"
                  @click="q.correct_answer = 'S'"
                  :class="q.correct_answer === 'S' ? 'bg-indigo-600 text-white shadow-sm font-black' : 'bg-white text-slate-600 hover:bg-slate-100 font-bold border border-slate-200'"
                  class="h-7 text-[10px] rounded-lg transition-all cursor-pointer"
                >
                  S (Setuju)
                </button>
                <button
                  type="button"
                  @click="q.correct_answer = 'TS'"
                  :class="q.correct_answer === 'TS' ? 'bg-indigo-600 text-white shadow-sm font-black' : 'bg-white text-slate-600 hover:bg-slate-100 font-bold border border-slate-200'"
                  class="h-7 text-[10px] rounded-lg transition-all cursor-pointer"
                >
                  TS (Tdk)
                </button>
              </div>

              <!-- 5. Menjodohkan (Matching) -->
              <div v-else-if="q.question_type === 'matching'" class="space-y-1.5">
                <div class="flex items-center justify-between gap-1">
                  <label class="block text-[8px] font-bold text-emerald-700 uppercase">Maks Skor</label>
                  <input
                    v-model.number="q.score_weight"
                    type="number"
                    min="0.5"
                    step="any"
                    placeholder="Skor"
                    class="w-16 bg-white border border-emerald-300 rounded-lg px-1.5 py-0.5 text-center text-xs font-bold text-emerald-900 focus:ring-1 focus:ring-emerald-400"
                  />
                </div>
                <div>
                  <label class="block text-[8px] font-bold text-emerald-700 uppercase">Kunci Jawaban</label>
                  <input
                    v-model="q.correct_answer"
                    type="text"
                    placeholder="1A,2C,3B"
                    class="w-full bg-white border border-emerald-300 rounded-lg px-2 py-1 text-center text-xs font-mono font-bold text-emerald-900 uppercase focus:ring-1 focus:ring-emerald-400"
                  />
                  <div class="text-[8px] text-emerald-700 font-medium mt-0.5">Format: 1A,2C,3B</div>
                </div>
              </div>

              <!-- 6. Isian Singkat (Short Answer) -->
              <div v-else-if="q.question_type === 'short_answer'" class="space-y-1">
                <label class="block text-[8px] font-bold text-blue-700 uppercase">Maks Skor</label>
                <input
                  v-model.number="q.score_weight"
                  type="number"
                  min="0.5"
                  step="any"
                  placeholder="Skor"
                  class="w-full bg-white border border-blue-300 rounded-lg px-1.5 py-1 text-center text-xs font-bold text-blue-900 focus:ring-1 focus:ring-blue-400"
                />
              </div>

              <!-- 7. Uraian / Essay -->
              <div v-else-if="q.question_type === 'essay'" class="space-y-1">
                <label class="block text-[8px] font-bold text-amber-700 uppercase">Maks Skor</label>
                <input
                  v-model.number="q.score_weight"
                  type="number"
                  min="0.5"
                  step="any"
                  placeholder="Skor"
                  class="w-full bg-white border border-amber-300 rounded-lg px-1.5 py-1 text-center text-xs font-bold text-amber-900 focus:ring-1 focus:ring-amber-400"
                />
              </div>
            </div>
          </div>
        </div>

        <!-- Save Keys Button & Auto Weight Sync -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-4 border-t border-slate-100">
          <div class="space-y-1.5">
            <div class="flex flex-wrap items-center gap-2 text-xs">
              <span class="px-2 py-0.5 rounded-lg bg-slate-100 text-slate-700 font-mono font-bold border border-slate-200">
                Poin Butir: {{ activeQuestionsPointSummary.objPoints }} Obj + {{ activeQuestionsPointSummary.essayPoints }} Uraian = {{ activeQuestionsPointSummary.totalPoints }} pt
              </span>
              <span class="text-[11px] font-semibold text-teal-700">
                (Proporsi Poin: {{ activeQuestionsPointSummary.autoPgPct }}% : {{ activeQuestionsPointSummary.autoEssayPct }}%)
              </span>
            </div>
            <label class="inline-flex items-center gap-2 text-xs text-slate-700 font-semibold cursor-pointer select-none">
              <input
                type="checkbox"
                v-model="autoSyncWeightsOnKeySave"
                class="rounded border-slate-300 text-teal-600 focus:ring-teal-500 cursor-pointer"
              />
              <span>Sinkronkan otomatis rasio bobot Objektif : Uraian ke total poin butir saat simpan</span>
            </label>
          </div>
          <span
            v-if="isExamTypeLocked(activeExam?.exam_type) && !isKurikulumQuickMode"
            class="px-5 py-3 bg-rose-50 text-rose-700 border border-rose-200 font-bold rounded-2xl text-xs flex items-center gap-2 shrink-0"
          >
            <Lock class="w-4 h-4" />
            <span>Kunci Jawaban Dikunci Kurikulum</span>
          </span>
          <button
            v-else
            @click="saveAnswerKeys"
            :disabled="savingKeys"
            class="px-8 py-3 bg-teal-600 hover:bg-teal-700 text-white font-bold rounded-2xl text-xs transition-all shadow-md shadow-teal-600/20 flex items-center justify-center gap-2 cursor-pointer disabled:opacity-50 shrink-0"
          >
            <Check class="w-4 h-4" />
            <span>{{ savingKeys ? 'Menyimpan & Menghitung Nilai...' : 'Simpan Kunci Jawaban' }}</span>
          </button>
        </div>
      </div>

      <!-- SUB-TAB 2: KOREKSI SISWA (FAST MATRIX) -->
      <div v-if="activeTab === 'grading'" class="bg-white rounded-2xl sm:rounded-[2rem] p-3.5 sm:p-6 shadow-sm border border-slate-100 space-y-6">
        <!-- Action Toolbar -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 p-4 sm:p-5 bg-teal-50/60 rounded-2xl border border-teal-100">
          <div class="space-y-1">
            <h3 class="text-xs sm:text-sm font-black text-teal-950 uppercase tracking-wider flex items-center gap-1.5">
              <span>🎯</span> Mode Koreksi Siswa (Cepat & Detail)
            </h3>
            <p class="text-[11px] sm:text-xs text-teal-700 font-medium leading-relaxed">
              Ketik deretan jawaban di kolom, atau klik tombol <strong class="text-teal-900 bg-white px-1.5 py-0.5 rounded border border-teal-200">Form Jawaban</strong>. Untuk siswa remedial, ketik nilai perbaikan pada kolom <strong class="text-teal-900">Nilai Remedial</strong> lalu klik <strong class="text-teal-900">Simpan & Hitung Koreksi</strong>.
            </p>
          </div>

          <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 flex-shrink-0 w-full md:w-auto">
            <button
              @click="openPrintPreview"
              type="button"
              class="px-4 py-2.5 sm:py-3 bg-white hover:bg-slate-50 active:scale-98 text-slate-700 border border-slate-200 font-bold rounded-2xl text-xs transition-all shadow-sm flex items-center justify-center gap-2 cursor-pointer w-full sm:w-auto"
              title="Buka Lembar Cetak Rekap Capaian Kelas per Bentuk Soal (Konsep 1)"
            >
              <Printer class="w-4 h-4 text-emerald-600" />
              <span>Cetak Rekap Capaian</span>
            </button>

            <button
              type="button"
              @click="activeTab = 'adjusted'"
              class="px-4 py-2.5 sm:py-3 bg-amber-50 hover:bg-amber-100 active:scale-98 text-amber-900 border border-amber-300 font-bold rounded-2xl text-xs transition-all shadow-sm flex items-center justify-center gap-1.5 cursor-pointer flex-shrink-0 w-full sm:w-auto"
              title="Olah nilai jadi bebas remedial untuk standar rapor"
            >
              <Award class="w-4 h-4 text-amber-600" />
              <span>Olah Nilai Jadi (Rapor)</span>
            </button>

            <button
              type="button"
              @click="resetAllCorrections"
              class="px-4 py-2.5 sm:py-3 bg-white hover:bg-rose-50 active:scale-98 text-rose-600 hover:text-rose-700 border border-slate-200 hover:border-rose-200 font-bold rounded-2xl text-xs transition-all shadow-sm flex items-center justify-center gap-1.5 cursor-pointer flex-shrink-0 w-full sm:w-auto"
              title="Kosongkan seluruh koreksi dan nilai siswa pada ujian ini"
            >
              <RotateCcw class="w-4 h-4" />
              <span>Reset Semua</span>
            </button>

            <button
              @click="submitAllGrades"
              :disabled="gradingProcessing"
              class="px-6 sm:px-7 py-2.5 sm:py-3 bg-teal-600 hover:bg-teal-700 active:scale-98 text-white font-bold rounded-2xl text-xs transition-all shadow-md shadow-teal-600/20 flex items-center justify-center gap-2 cursor-pointer disabled:opacity-50 flex-shrink-0 w-full sm:w-auto"
            >
              <Zap class="w-4 h-4" />
              <span>{{ gradingProcessing ? 'Memproses Koreksi...' : 'Simpan & Hitung Koreksi' }}</span>
            </button>
          </div>
        </div>

        <!-- Rombel Switcher, Pencarian Siswa & Filter Status Koreksi -->
        <div class="flex flex-col gap-3 p-3.5 bg-slate-50/90 rounded-2xl border border-slate-200/80">
          <div v-if="studentRombelTabs.length > 2" class="flex items-center justify-between gap-3 flex-wrap pb-2.5 border-b border-slate-200/70">
            <div class="flex items-center gap-2 flex-wrap">
              <span class="text-[11px] font-black text-slate-600 uppercase tracking-wider mr-1">🏫 Pilih Rombel:</span>
              <button
                v-for="rtab in studentRombelTabs"
                :key="'grading-rombel-' + rtab.key"
                type="button"
                @click="selectedStudentRombel = rtab.key"
                class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all flex items-center gap-1.5 cursor-pointer shadow-2xs"
                :class="selectedStudentRombel === rtab.key ? 'bg-teal-600 text-white shadow-md shadow-teal-600/20' : 'bg-white hover:bg-slate-100 text-slate-700 border border-slate-200'"
              >
                <span>{{ rtab.label }}</span>
                <span
                  class="px-1.5 py-0.2 rounded-full text-[10px] font-black"
                  :class="selectedStudentRombel === rtab.key ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600'"
                >
                  {{ rtab.count }}
                </span>
              </button>
            </div>
          </div>

          <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <!-- Kotak Pencarian Siswa + Filter Status Koreksi -->
            <div class="flex flex-col sm:flex-row sm:items-center gap-2.5 flex-1 flex-wrap">
              <div class="relative w-full sm:w-64 md:w-72">
                <Search class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                <input
                  v-model="studentSearchQuery"
                  type="text"
                  placeholder="Cari nama atau NISN siswa..."
                  class="w-full pl-9 pr-8 py-2 bg-white border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-teal-400 focus:border-teal-400 transition-all shadow-2xs"
                />
                <button
                  v-if="studentSearchQuery"
                  type="button"
                  @click="studentSearchQuery = ''"
                  class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer"
                  title="Bersihkan pencarian"
                >
                  <X class="w-3.5 h-3.5" />
                </button>
              </div>

              <div class="flex items-center gap-1.5 flex-wrap">
                <button
                  type="button"
                  @click="studentCorrectionFilter = 'all'"
                  class="px-3 py-1.5 rounded-xl text-[11px] font-bold transition-all cursor-pointer border shadow-2xs flex items-center gap-1.5"
                  :class="studentCorrectionFilter === 'all' ? 'bg-slate-800 text-white border-slate-800' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-100'"
                >
                  <span>Semua</span>
                  <span class="px-1.5 py-0.2 rounded-full text-[10px] font-black" :class="studentCorrectionFilter === 'all' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600'">
                    {{ studentCorrectionCounts.total }}
                  </span>
                </button>
                <button
                  type="button"
                  @click="studentCorrectionFilter = 'ungraded'"
                  class="px-3 py-1.5 rounded-xl text-[11px] font-bold transition-all cursor-pointer border shadow-2xs flex items-center gap-1.5"
                  :class="studentCorrectionFilter === 'ungraded' ? 'bg-rose-600 text-white border-rose-600' : 'bg-white text-rose-700 border-rose-200 hover:bg-rose-50'"
                >
                  <span class="w-2 h-2 rounded-full" :class="studentCorrectionFilter === 'ungraded' ? 'bg-white animate-pulse' : 'bg-rose-500 animate-pulse'"></span>
                  <span>Belum Dikoreksi</span>
                  <span class="px-1.5 py-0.2 rounded-full text-[10px] font-black" :class="studentCorrectionFilter === 'ungraded' ? 'bg-white/20 text-white' : 'bg-rose-100 text-rose-700'">
                    {{ studentCorrectionCounts.ungraded }}
                  </span>
                </button>
                <button
                  type="button"
                  @click="studentCorrectionFilter = 'graded'"
                  class="px-3 py-1.5 rounded-xl text-[11px] font-bold transition-all cursor-pointer border shadow-2xs flex items-center gap-1.5"
                  :class="studentCorrectionFilter === 'graded' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-emerald-700 border-emerald-200 hover:bg-emerald-50'"
                >
                  <span class="w-2 h-2 rounded-full" :class="studentCorrectionFilter === 'graded' ? 'bg-white' : 'bg-emerald-500'"></span>
                  <span>Sudah Dikoreksi</span>
                  <span class="px-1.5 py-0.2 rounded-full text-[10px] font-black" :class="studentCorrectionFilter === 'graded' ? 'bg-white/20 text-white' : 'bg-emerald-100 text-emerald-700'">
                    {{ studentCorrectionCounts.graded }}
                  </span>
                </button>
              </div>
            </div>

            <div class="flex items-center gap-2.5 flex-wrap">
              <button
                v-if="emptySubmittedStudents.length > 0"
                type="button"
                @click="cleanEmptySubmittedStudents"
                :disabled="cleaningEmptyStudents"
                class="px-3 py-1.5 rounded-xl text-[11px] font-bold transition-all cursor-pointer border bg-amber-50 hover:bg-amber-100 text-amber-800 border-amber-300 shadow-2xs flex items-center gap-1.5 disabled:opacity-50"
                title="Kembalikan siswa yang tersimpan dengan nilai 0 karena jawaban & skornya masih kosong menjadi Belum Dikoreksi"
              >
                <RotateCcw class="w-3.5 h-3.5 text-amber-700" />
                <span>{{ cleaningEmptyStudents ? 'Membersihkan...' : `Bersihkan ${emptySubmittedStudents.length} Nilai Kosong` }}</span>
              </button>
              <span class="text-[11px] font-medium text-slate-500 whitespace-nowrap">
                Menampilkan <strong>{{ displayedGradingStudents.length }}</strong> dari {{ filteredActiveStudents.length }} siswa
              </span>
            </div>
          </div>
        </div>

        <!-- Panel Khusus Kurikulum: Kotak Input Nilai Langsung Otomatis -->
        <div
          v-if="isKurikulumQuickMode"
          class="p-4 bg-gradient-to-r from-indigo-50 via-purple-50/60 to-teal-50/50 rounded-2xl border border-indigo-200/90 flex flex-col lg:flex-row lg:items-center justify-between gap-3"
        >
          <div class="space-y-1">
            <div class="flex items-center gap-2 flex-wrap">
              <span class="px-2.5 py-0.5 rounded-full bg-indigo-600 text-white text-[10px] font-black uppercase tracking-wider shadow-2xs">
                Khusus Akun Kurikulum
              </span>
              <span class="text-xs sm:text-sm font-black text-indigo-950">
                Kotak Nilai Langsung &rarr; Otomatis Mengisi Semua Butir Soal
              </span>
              <span
                v-if="examMissingObjectiveKeysCount > 0"
                class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 border border-amber-300 text-[10px] font-bold"
              >
                ⚠️ {{ examMissingObjectiveKeysCount }} soal objektif belum berkunci
              </span>
            </div>
            <p class="text-[11px] text-indigo-900/80 font-medium leading-relaxed">
              Ketik angka nilai (<strong>0–100</strong>) atau <strong>Paste (Ctrl+V)</strong> daftar nilai dari Excel ke kotak <strong>Nilai Langsung</strong>. Seluruh jawaban PG, PGK, B/S, Menjodohkan, Isian &amp; skor Uraian otomatis terisi proporsional sesuai soal guru (hanya siswa yang diubah yang disimpan, aman tidak menimpa data guru).
            </p>
          </div>
          <div class="flex items-center gap-2 flex-shrink-0 flex-wrap">
            <button
              type="button"
              @click="fillUngradedWithTargetKkm"
              :disabled="studentCorrectionCounts.ungraded === 0"
              class="px-3.5 py-2 rounded-xl bg-white hover:bg-indigo-100 text-indigo-800 border border-indigo-300 text-xs font-extrabold transition-all cursor-pointer shadow-2xs disabled:opacity-40 disabled:cursor-not-allowed flex items-center gap-1.5"
              title="Otomatis isi nilai pas KKM untuk semua siswa yang masih Belum Dikoreksi di tampilan ini"
            >
              <Target class="w-3.5 h-3.5 text-indigo-600" />
              <span>Isi KKM ({{ activeExam?.kkm || 75 }}) ke {{ studentCorrectionCounts.ungraded }} Kosong</span>
            </button>
          </div>
        </div>

        <!-- Student Answer Rows -->
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs text-slate-600">
            <thead class="bg-slate-50 text-[11px] font-black uppercase tracking-wider text-slate-400 border-b border-slate-100">
              <tr>
                <th class="px-4 py-3.5 w-12 text-center">No</th>
                <th class="px-4 py-3.5 min-w-[160px] sm:min-w-[180px]">Nama Siswa</th>
                <th v-if="isKurikulumQuickMode" class="px-3 py-3.5 min-w-[145px] text-center bg-indigo-50/70 text-indigo-800 border-x border-indigo-100">
                  <div>Nilai Langsung</div>
                  <span class="text-[9px] font-semibold normal-case text-indigo-600 block">Ketik / Paste Excel (0–100)</span>
                </th>
                <th class="px-4 py-3.5 min-w-[340px] sm:min-w-[420px]">
                  <div>Jawaban PG Biasa ({{ pgBiasaQuestionsCount }} Butir)</div>
                  <span v-if="hasComplexQuestions" class="text-[9px] font-normal text-teal-700 normal-case block">
                    *Gunakan tombol "Form Jawaban" untuk PGK, Menjodohkan, B/S & Isian
                  </span>
                </th>
                <th v-if="manualScoredQuestionsCount > 0" class="px-4 py-3.5 text-center min-w-[140px]">Nilai Menjodohkan / Isian / Uraian</th>
                <th class="px-4 py-3.5 text-center min-w-[90px]">Benar / Salah</th>
                <th class="px-4 py-3.5 text-center min-w-[80px]">Nilai Ujian</th>
                <th class="px-4 py-3.5 text-center min-w-[100px]">Nilai Remedial</th>
                <th class="px-4 py-3.5 text-center min-w-[90px]">Status</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr
                v-for="(student, idx) in displayedGradingStudents"
                :key="student.id"
                class="transition-all duration-300"
                :class="getStudentRowClass(student)"
              >
                <td class="px-4 py-3 text-center font-bold text-slate-400">{{ idx + 1 }}</td>
                <td class="px-4 py-3">
                  <div class="flex items-center gap-2">
                    <span class="font-bold text-slate-800 font-lexend">{{ student.name }}</span>
                    <span v-if="isMultiRombelExam && student.origin_class_name && student.origin_class_name !== '-'" class="px-1.5 py-0.5 rounded text-[9px] font-extrabold bg-teal-50 text-teal-700 border border-teal-200" :title="'Rombel Asal: ' + student.origin_class_name">
                      {{ student.origin_class_name }}
                    </span>
                    <span
                      v-if="recentlySavedStudentIds.includes(student.id)"
                      class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full bg-emerald-600 text-white text-[9px] font-black animate-pop-in shadow-2xs"
                    >
                      <Check class="w-2.5 h-2.5" />
                      Tersimpan
                    </span>
                  </div>
                  <div class="text-[10px] text-slate-400 font-mono">NISN: {{ student.nisn || '-' }} • {{ student.gender === 'L' ? 'Laki-laki' : 'Perempuan' }}</div>
                </td>
                <!-- Kotak Input Nilai Langsung (Khusus Kurikulum) -->
                <td v-if="isKurikulumQuickMode" class="px-3 py-3 text-center bg-indigo-50/25 border-x border-indigo-100/80">
                  <div class="flex flex-col items-center gap-1">
                    <input
                      v-model="student.kurikulum_target_score"
                      @input="onKurikulumTargetInput(student)"
                      @keydown.enter.prevent="focusAdjacentKurikulumTarget(idx, 1)"
                      @keydown.down.prevent="focusAdjacentKurikulumTarget(idx, 1)"
                      @keydown.up.prevent="focusAdjacentKurikulumTarget(idx, -1)"
                      @paste="onKurikulumTargetPaste($event, idx)"
                      type="number"
                      min="0"
                      max="100"
                      step="any"
                      placeholder="0–100"
                      class="kurikulum-target-input w-20 bg-white border border-indigo-300 rounded-xl py-1.5 px-2 text-center text-xs font-black text-indigo-950 focus:outline-none focus:ring-2 focus:ring-indigo-500 shadow-2xs transition-all"
                      title="Ketik nilai target siswa (0-100) atau Paste daftar nilai dari Excel"
                    />
                    <span
                      v-if="student.kurikulum_preview"
                      class="text-[9px] font-bold font-mono leading-tight"
                      :class="Math.abs(student.kurikulum_preview.totalScore - Number(student.kurikulum_target_score)) >= 0.05 ? 'text-amber-700' : 'text-indigo-700'"
                    >
                      {{ Math.abs(student.kurikulum_preview.totalScore - Number(student.kurikulum_target_score)) >= 0.05 ? `≈ ${student.kurikulum_preview.totalScore}` : `✓ ${student.kurikulum_preview.totalScore}` }}
                      ({{ student.kurikulum_preview.correctPgCount }}B/{{ student.kurikulum_preview.wrongPgCount }}S)
                    </span>
                  </div>
                </td>
                <td class="px-4 py-3 min-w-[340px] sm:min-w-[420px]">
                  <div class="flex items-center gap-1 sm:gap-1.5 flex-nowrap">
                    <button
                      type="button"
                      @click="openStudentModal(student, idx)"
                      class="px-2 sm:px-2.5 py-1.5 rounded-xl text-xs font-bold transition-all flex items-center gap-1 sm:gap-1.5 cursor-pointer flex-shrink-0 shadow-2xs active:scale-95"
                      :class="hasComplexQuestions ? 'bg-teal-600 hover:bg-teal-700 text-white shadow-teal-600/20' : 'bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200'"
                      :title="hasComplexQuestions ? 'Buka form interaktif untuk mengisi PGK, B/S, Menjodohkan, Isian' : 'Buka form jawaban lengkap'"
                    >
                      <FileText class="w-3.5 h-3.5" />
                      <span class="hidden sm:inline">{{ hasComplexQuestions ? 'Form Jawaban' : 'Detail' }}</span>
                      <span class="sm:hidden text-[11px]">Form</span>
                    </button>

                    <button
                      type="button"
                      @click="fillStudentWithKKM(student)"
                      class="p-1.5 sm:p-2 rounded-xl bg-slate-100 hover:bg-amber-50 active:scale-95 text-slate-500 hover:text-amber-600 border border-slate-200 hover:border-amber-200 transition-all cursor-pointer flex-shrink-0"
                      :title="`Isi jawaban siswa ini pas dengan KKM (${activeExam?.kkm || 75})`"
                    >
                      <Target class="w-3.5 h-3.5" />
                    </button>

                    <button
                      type="button"
                      @click="fillStudentWithAnswerKeys(student)"
                      class="p-1.5 sm:p-2 rounded-xl bg-slate-100 hover:bg-teal-50 active:scale-95 text-slate-500 hover:text-teal-700 border border-slate-200 hover:border-teal-200 transition-all cursor-pointer flex-shrink-0"
                      title="Salin 100% kunci jawaban lengkap ke siswa ini"
                    >
                      <Sparkles class="w-3.5 h-3.5" />
                    </button>

                    <button
                      type="button"
                      @click="resetStudentCorrection(student)"
                      class="p-1.5 sm:p-2 rounded-xl bg-slate-100 hover:bg-rose-50 active:scale-95 text-slate-500 hover:text-rose-600 border border-slate-200 hover:border-rose-200 transition-all cursor-pointer flex-shrink-0"
                      title="Kosongkan / Reset koreksi dan nilai siswa ini"
                    >
                      <RotateCcw class="w-3.5 h-3.5" />
                    </button>

                    <input
                      v-model="student.answer_string"
                      @input="onAnswerStringInput(student)"
                      type="text"
                      :maxlength="pgBiasaQuestionsCount"
                      :placeholder="pgBiasaQuestionsCount > 0 ? `Ketik ${pgBiasaQuestionsCount} jawaban PG...` : 'Gunakan Form Jawaban'"
                      :disabled="pgBiasaQuestionsCount === 0"
                      class="w-full min-w-[80px] bg-slate-50 border border-slate-200 rounded-xl px-2.5 sm:px-3 py-1.5 sm:py-2 text-xs font-mono font-bold text-slate-800 tracking-widest uppercase focus:ring-2 focus:ring-teal-400 disabled:opacity-40"
                    />
                    <span class="text-[10px] font-mono text-slate-400 font-bold flex-shrink-0 w-10 sm:w-12 text-right">
                      {{ (student.answer_string || '').length }}/{{ pgBiasaQuestionsCount }}
                    </span>
                  </div>
                </td>
                <td v-if="manualScoredQuestionsCount > 0" class="px-4 py-3 text-center">
                  <div class="flex items-center justify-center gap-1.5 flex-wrap">
                    <div v-for="eq in manualScoredQuestions" :key="eq.id || eq.question_number" class="flex flex-col items-center">
                      <span
                        class="text-[9px] font-bold"
                        :class="[
                          eq.question_type === 'matching' ? 'text-emerald-700' :
                          eq.question_type === 'short_answer' ? 'text-blue-600' : 'text-amber-600'
                        ]"
                      >
                        No.{{ eq.question_number }}
                      </span>
                      <input
                        v-model.number="student.essay_scores[String(eq.question_number)]"
                        type="number"
                        min="0"
                        :max="eq.score_weight || (eq.question_type === 'essay' ? 10 : (eq.question_type === 'matching' ? 4 : 2))"
                        step="any"
                        :placeholder="`0-${eq.score_weight || (eq.question_type === 'essay' ? 10 : (eq.question_type === 'matching' ? 4 : 2))}`"
                        class="w-14 bg-white border border-slate-200 rounded-lg py-1 text-center text-xs font-bold text-slate-800 focus:ring-2 focus:ring-teal-400"
                        :title="
                          eq.question_type === 'matching' ? `Menjodohkan No. ${eq.question_number} (Maks: ${eq.score_weight || 4})` :
                          eq.question_type === 'short_answer' ? `Isian Singkat (Maks: ${eq.score_weight || 2})` :
                          `Uraian (Maks: ${eq.score_weight || 10})`
                        "
                      />
                    </div>
                  </div>
                </td>
                <td class="px-4 py-3 text-center">
                  <span v-if="isStudentEffectivelyGraded(student)" class="font-bold text-slate-700">
                    <span class="text-emerald-600">{{ student.correct_pg_count }} B</span> /
                    <span class="text-rose-600">{{ student.wrong_pg_count }} S</span>
                  </span>
                  <span v-else class="text-slate-400 text-[11px]">-</span>
                </td>
                <td class="px-4 py-3 text-center">
                  <span v-if="isStudentEffectivelyGraded(student)" class="text-sm font-black font-lexend" :class="student.total_score >= activeExam.kkm ? 'text-emerald-600' : 'text-rose-600'">
                    {{ student.total_score }}
                  </span>
                  <span v-else class="text-slate-400 text-[11px]">-</span>
                </td>

                <!-- Nilai Remedial Column -->
                <td class="px-4 py-3 text-center">
                  <div class="flex items-center justify-center">
                    <input
                      v-if="isStudentEffectivelyGraded(student)"
                      v-model.number="student.remedial_score"
                      type="number"
                      min="0"
                      max="100"
                      :placeholder="student.total_score < activeExam.kkm ? '0-100' : '-'"
                      :class="[
                        (student.remedial_score && student.remedial_score >= activeExam.kkm) ? 'border-teal-400 bg-teal-50/60 text-teal-900 focus:ring-teal-400' :
                        (student.total_score < activeExam.kkm ? 'border-rose-300 bg-rose-50/30 text-rose-900 focus:ring-rose-400' : 'border-slate-200 bg-slate-50 text-slate-400')
                      ]"
                      class="w-16 border rounded-xl py-1 text-center text-xs font-black focus:ring-2 transition-all shadow-2xs"
                      :title="student.total_score < activeExam.kkm ? 'Ketik nilai setelah siswa selesai remedial' : 'Siswa sudah tuntas'"
                    />
                    <span v-else class="text-slate-400 text-[11px]">-</span>
                  </div>
                </td>

                <!-- Status Column -->
                <td class="px-4 py-3 text-center">
                  <span
                    v-if="getStudentCorrectionStatus(student) === 'draft'"
                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[10px] font-black uppercase tracking-wider border bg-amber-50 text-amber-800 border-amber-300 shadow-2xs animate-pop-in"
                    title="Ada perubahan jawaban/nilai yang belum disimpan ke database"
                  >
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-ping"></span>
                    <span>Draft (Belum Simpan)</span>
                  </span>
                  <span
                    v-else-if="isStudentEffectivelyGraded(student)"
                    :class="[
                      (student.remedial_score && student.remedial_score >= activeExam.kkm) ? 'bg-teal-50 text-teal-800 border-teal-300' :
                      (student.total_score >= activeExam.kkm ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200')
                    ]"
                    class="px-2.5 py-1 rounded-lg text-[10px] font-black uppercase tracking-wider border shadow-2xs inline-block"
                  >
                    {{ (student.remedial_score && student.remedial_score >= activeExam.kkm) ? '🟢 TUNTAS (REMEDIAL)' : (student.total_score >= activeExam.kkm ? '🟢 TUNTAS' : '🔴 REMEDIAL') }}
                  </span>
                  <span
                    v-else
                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[10px] font-black uppercase tracking-wider border bg-rose-50 text-rose-700 border-rose-200 shadow-2xs"
                  >
                    <span class="w-1.5 h-1.5 rounded-full bg-rose-500 animate-pulse"></span>
                    <span>Belum Dikoreksi</span>
                  </span>
                </td>
              </tr>
              <tr v-if="displayedGradingStudents.length === 0">
                <td :colspan="manualScoredQuestionsCount > 0 ? (isKurikulumQuickMode ? 9 : 8) : (isKurikulumQuickMode ? 8 : 7)" class="px-4 py-10 text-center">
                  <div class="flex flex-col items-center justify-center gap-2 text-slate-400">
                    <Search class="w-7 h-7 text-slate-300" />
                    <p class="text-xs font-bold text-slate-600">Tidak ada siswa yang sesuai dengan pencarian atau filter status.</p>
                    <button
                      v-if="studentSearchQuery || studentCorrectionFilter !== 'all'"
                      type="button"
                      @click="studentSearchQuery = ''; studentCorrectionFilter = 'all'"
                      class="px-3 py-1.5 rounded-xl bg-teal-50 hover:bg-teal-100 text-teal-700 text-xs font-bold border border-teal-200 cursor-pointer transition-colors"
                    >
                      Reset Pencarian &amp; Filter
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- FLOATING STICKY ACTION BAR UNTUK MOBILE / DESKTOP (JIKA ADA PERUBAHAN DRAFT) -->
        <transition
          enter-active-class="transition duration-300 ease-out transform"
          enter-from-class="translate-y-full opacity-0"
          enter-to-class="translate-y-0 opacity-100"
          leave-active-class="transition duration-200 ease-in transform"
          leave-from-class="translate-y-0 opacity-100"
          leave-to-class="translate-y-full opacity-0"
        >
          <div
            v-if="activeTab === 'grading' && !showStudentModal && hasUnsavedTableChanges"
            class="fixed bottom-4 inset-x-3 sm:inset-x-auto sm:right-6 sm:max-w-md z-40 bg-slate-950/95 backdrop-blur-md text-white p-3 sm:px-4 sm:py-3 rounded-2xl shadow-2xl border border-teal-500/50 flex items-center justify-between gap-3 animate-pulse-subtle"
          >
            <div class="flex items-center gap-2.5 min-w-0">
              <span class="w-2.5 h-2.5 rounded-full bg-amber-400 animate-ping flex-shrink-0"></span>
              <div class="text-xs truncate">
                <span class="font-bold text-amber-300 block">Ada draft belum tersimpan!</span>
                <span class="text-slate-300 text-[10px]">Klik simpan untuk memproses nilai</span>
              </div>
            </div>
            <button
              type="button"
              @click="submitAllGrades"
              :disabled="gradingProcessing"
              class="px-3.5 py-2 bg-gradient-to-r from-teal-500 to-emerald-500 hover:from-teal-400 hover:to-emerald-400 active:scale-95 text-slate-950 font-black rounded-xl text-xs transition-all flex items-center gap-1.5 cursor-pointer shadow-lg disabled:opacity-50 flex-shrink-0"
            >
              <Zap class="w-3.5 h-3.5 fill-slate-950" />
              <span>{{ gradingProcessing ? 'Menyimpan...' : 'Simpan Semua' }}</span>
            </button>
          </div>
        </transition>
      </div>

      <!-- SUB-TAB 2.5: PENGOLAHAN NILAI JADI (STANDAR RAPOR BEBAS REMEDIAL) -->
      <div v-if="activeTab === 'adjusted'" class="bg-white rounded-2xl sm:rounded-[2rem] p-3.5 sm:p-6 shadow-sm border border-slate-100 space-y-6">
        <!-- Header & Deskripsi Kebijakan Sekolah -->
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-4 border-b border-slate-100">
          <div class="space-y-1">
            <div class="flex items-center gap-2">
              <span class="w-9 h-9 rounded-xl bg-amber-500 text-white flex items-center justify-center shadow-md shadow-amber-500/20">
                <Award class="w-5 h-5" />
              </span>
              <h2 class="text-base font-black text-slate-800 font-lexend uppercase tracking-wider">
                Pengolahan Nilai Jadi (Standar Rapor Bebas Remedial)
              </h2>
              <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-black uppercase tracking-wider border border-emerald-300">
                100% Lulus &ge; KKM {{ activeExam.kkm }}
              </span>
            </div>
            <p class="text-xs text-slate-500 font-medium">
              Nilai asli koreksi tetap tersimpan murni. Nilai Jadi di bawah ini adalah nilai resmi untuk <strong>Buku Nilai / Rapor</strong> yang disesuaikan secara proporsional agar tidak ada siswa berstatus remedial.
            </p>
          </div>

          <div class="flex items-center gap-2 flex-wrap">
            <button
              @click="openAdjustedPrintModal"
              type="button"
              class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 active:scale-95 text-white font-bold rounded-xl text-xs transition-all shadow-md shadow-emerald-600/20 flex items-center gap-2 cursor-pointer"
            >
              <Printer class="w-4 h-4" />
              <span>Cetak Rekap Nilai Jadi</span>
            </button>

            <button
              @click="syncToGrades"
              :disabled="syncingGrades"
              type="button"
              class="px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 active:scale-95 text-white font-bold rounded-xl text-xs transition-all shadow-md shadow-indigo-600/20 flex items-center gap-2 cursor-pointer disabled:opacity-50"
              title="Sinkronkan Nilai Jadi ke Buku Nilai / Rapor Siswa"
            >
              <Send class="w-4 h-4" />
              <span>{{ syncingGrades ? 'Menyinkronkan...' : 'Kirim ke Buku Nilai' }}</span>
            </button>

            <!-- TOMBOL BARU: SETOR KE RAPOT ASTS -->
            <button
              @click="syncToAstsReport"
              :disabled="syncingAsts"
              type="button"
              class="px-4 py-2.5 bg-gradient-to-r from-emerald-600 to-teal-700 hover:from-emerald-700 hover:to-teal-800 active:scale-95 text-white font-bold rounded-xl text-xs transition-all shadow-md shadow-emerald-600/20 flex items-center gap-2 cursor-pointer disabled:opacity-50"
              :title="`Setorkan Nilai Jadi ini ke Lembar Rapor Tengah Semester (ASTS ${activeExam?.semester === 'genap' ? 'Genap' : 'Ganjil'})`"
            >
              <Send class="w-4 h-4 text-emerald-200" />
              <span>{{ syncingAsts ? 'Menyetorkan...' : `📥 Setor ke Rapot ASTS (${activeExam?.semester === 'genap' ? 'Genap' : 'Ganjil'})` }}</span>
            </button>

            <button
              @click="saveAdjustedScores"
              :disabled="gradingProcessing"
              type="button"
              class="px-5 py-2.5 bg-teal-600 hover:bg-teal-700 active:scale-95 text-white font-bold rounded-xl text-xs transition-all shadow-md shadow-teal-600/20 flex items-center gap-2 cursor-pointer disabled:opacity-50"
            >
              <Check class="w-4 h-4" />
              <span>{{ gradingProcessing ? 'Menyimpan...' : 'Simpan Nilai Jadi' }}</span>
            </button>
          </div>
        </div>

        <!-- Perbandingan Statistik: Nilai Asli vs Nilai Jadi -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
          <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200">
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Rata-rata Nilai Asli</span>
            <div class="text-xl font-black text-slate-700 font-lexend mt-0.5">
              {{ adjustedStats.originalAvg }}
            </div>
            <span class="text-[10px] text-slate-500 font-medium">Ketuntasan Asli: {{ adjustedStats.originalPassPct }}% ({{ adjustedStats.originalPassed }}/{{ adjustedStats.counted }} siswa)</span>
          </div>

          <div class="p-4 rounded-2xl bg-teal-50/70 border border-teal-200">
            <span class="text-[10px] font-bold text-teal-600 uppercase tracking-wider block">Rata-rata Nilai Jadi</span>
            <div class="text-xl font-black text-teal-800 font-lexend mt-0.5">
              {{ adjustedStats.adjustedAvg }}
            </div>
            <span class="text-[10px] text-teal-700 font-medium">Selisih Kenaikan: +{{ (adjustedStats.adjustedAvg - adjustedStats.originalAvg).toFixed(1) }} Poin</span>
          </div>

          <div class="p-4 rounded-2xl bg-emerald-50/70 border border-emerald-200">
            <span class="text-[10px] font-bold text-emerald-600 uppercase tracking-wider block">Ketuntasan Rapor Akhir</span>
            <div class="text-xl font-black text-emerald-700 font-lexend mt-0.5">
              {{ adjustedStats.adjustedPassPct }}% TUNTAS
            </div>
            <span class="text-[10px] text-emerald-700 font-semibold">100% Memenuhi KKTP (Bebas Remedial)</span>
          </div>

          <div class="p-4 rounded-2xl bg-amber-50/70 border border-amber-200">
            <span class="text-[10px] font-bold text-amber-700 uppercase tracking-wider block">Standar KKM / KKTP</span>
            <div class="text-xl font-black text-amber-900 font-lexend mt-0.5">
              {{ activeExam.kkm }}
            </div>
            <span class="text-[10px] text-amber-800 font-medium">Batas Terendah Nilai Jadi</span>
          </div>
        </div>

        <!-- GENERATOR OTOMATIS NILAI JADI TOOLBAR -->
        <div class="p-5 bg-gradient-to-r from-amber-500/10 via-teal-500/10 to-emerald-500/10 border border-amber-200/80 rounded-3xl space-y-3">
          <div class="flex flex-col md:flex-row md:items-center justify-between gap-2">
            <div>
              <h3 class="text-xs font-black text-slate-900 uppercase tracking-wider flex items-center gap-1.5 font-lexend">
                <Sparkles class="w-4 h-4 text-amber-600" />
                <span>Generator Cepat Nilai Jadi (1-Klik Tanpa Remedial)</span>
              </h3>
              <p class="text-[11px] text-slate-600 font-medium mt-0.5">
                Pilih formula di bawah ini untuk mengolah nilai seluruh siswa secara otomatis dan berkeadilan:
              </p>
            </div>
            <div class="flex items-center gap-1.5 text-xs">
              <span class="text-slate-500 text-[11px]">Batas KKM: <strong class="text-slate-800">{{ activeExam.kkm }}</strong></span>
            </div>
          </div>

          <div class="flex items-center gap-2 flex-wrap pt-1">
            <button
              type="button"
              @click="applyBoostToKKM"
              class="px-4 py-2 rounded-xl bg-white hover:bg-emerald-50 active:scale-95 text-emerald-800 font-bold text-xs border border-emerald-300 shadow-sm transition-all flex items-center gap-1.5 cursor-pointer"
              title="Angkat seluruh siswa di bawah KKM menjadi KKM/75, siswa &ge; KKM tetap nilainya"
            >
              <span>✨ 1-Klik Angkat ke KKM ({{ activeExam.kkm }})</span>
            </button>

            <button
              type="button"
              @click="applyProportionalCurve"
              class="px-4 py-2 rounded-xl bg-white hover:bg-teal-50 active:scale-95 text-teal-800 font-bold text-xs border border-teal-300 shadow-sm transition-all flex items-center gap-1.5 cursor-pointer"
              title="Konversi kurva proporsional: Terendah = KKM, Tertinggi = 98, urutan ranking tetap konsisten"
            >
              <span>📈 Konversi Kurva Proporsional</span>
            </button>

            <button
              type="button"
              @click="applyFlatBonus(5)"
              class="px-3 py-2 rounded-xl bg-white hover:bg-amber-50 active:scale-95 text-amber-800 font-bold text-xs border border-amber-300 shadow-sm transition-all flex items-center gap-1 cursor-pointer"
              title="Tambah +5 poin ke semua siswa"
            >
              <span>➕ Tambah +5 Poin</span>
            </button>

            <button
              type="button"
              @click="applyFlatBonus(10)"
              class="px-3 py-2 rounded-xl bg-white hover:bg-amber-50 active:scale-95 text-amber-800 font-bold text-xs border border-amber-300 shadow-sm transition-all flex items-center gap-1 cursor-pointer"
              title="Tambah +10 poin ke semua siswa"
            >
              <span>➕ Tambah +10 Poin</span>
            </button>

            <button
              type="button"
              @click="clearRemedialScores"
              class="px-3 py-2 rounded-xl bg-white hover:bg-rose-50 active:scale-95 text-rose-600 font-bold text-xs border border-rose-200 shadow-sm transition-all flex items-center gap-1 cursor-pointer ml-auto"
              title="Kosongkan semua nilai jadi (kembali kosong / fallback ke nilai asli)"
            >
              <RotateCcw class="w-3.5 h-3.5" />
              <span>Kosongkan Nilai Jadi</span>
            </button>

            <button
              type="button"
              @click="resetAdjustedToOriginal"
              class="px-3 py-2 rounded-xl bg-white hover:bg-slate-100 active:scale-95 text-slate-600 font-bold text-xs border border-slate-300 shadow-sm transition-all flex items-center gap-1 cursor-pointer"
              title="Kembalikan nilai jadi sama dengan nilai asli"
            >
              <RotateCcw class="w-3.5 h-3.5" />
              <span>Reset ke Asli</span>
            </button>
          </div>
        </div>

        <!-- Rombel Switcher & Pencarian Siswa (Tab Olah Nilai Jadi) -->
        <div class="flex flex-col gap-3 p-3.5 bg-slate-50/90 rounded-2xl border border-slate-200/80">
          <div v-if="studentRombelTabs.length > 2" class="flex items-center gap-2 flex-wrap pb-2.5 border-b border-slate-200/70">
            <span class="text-[11px] font-black text-slate-600 uppercase tracking-wider mr-1">🏫 Pilih Rombel:</span>
            <button
              v-for="rtab in studentRombelTabs"
              :key="'adjusted-rombel-' + rtab.key"
              type="button"
              @click="selectedStudentRombel = rtab.key"
              class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all flex items-center gap-1.5 cursor-pointer shadow-2xs"
              :class="selectedStudentRombel === rtab.key ? 'bg-teal-600 text-white shadow-md shadow-teal-600/20' : 'bg-white hover:bg-slate-100 text-slate-700 border border-slate-200'"
            >
              <span>{{ rtab.label }}</span>
              <span
                class="px-1.5 py-0.2 rounded-full text-[10px] font-black"
                :class="selectedStudentRombel === rtab.key ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600'"
              >
                {{ rtab.count }}
              </span>
            </button>
          </div>
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
            <div class="relative w-full sm:w-72">
              <Search class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
              <input
                v-model="studentSearchQuery"
                type="text"
                placeholder="Cari nama atau NISN siswa..."
                class="w-full pl-9 pr-8 py-2 bg-white border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-amber-400 focus:border-amber-400 transition-all shadow-2xs"
              />
              <button
                v-if="studentSearchQuery"
                type="button"
                @click="studentSearchQuery = ''"
                class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer"
                title="Bersihkan pencarian"
              >
                <X class="w-3.5 h-3.5" />
              </button>
            </div>
            <span class="text-[11px] font-medium text-slate-500">
              Menampilkan <strong>{{ displayedAdjustedStudents.length }}</strong> dari {{ filteredActiveStudents.length }} siswa
            </span>
          </div>
        </div>

        <!-- TABEL RINCIAN NILAI JADI PER SISWA -->
        <div class="overflow-x-auto">
          <table class="w-full text-left text-xs text-slate-700 border-collapse">
            <thead class="bg-slate-50 text-[11px] font-black uppercase tracking-wider text-slate-400 border-b border-slate-200">
              <tr>
                <th class="px-4 py-3.5 w-12 text-center">No</th>
                <th class="px-4 py-3.5 min-w-[200px]">Nama Siswa</th>
                <th class="px-4 py-3.5 text-center w-28">Nilai Asli (Murni)</th>
                <th class="px-4 py-3.5 text-center w-36 bg-amber-50/60 text-amber-900 border-x border-amber-200/80">
                  <span>Nilai Jadi (Rapor)</span>
                  <span class="block text-[9px] font-normal normal-case text-amber-700">*Bisa diedit langsung</span>
                </th>
                <th class="px-4 py-3.5 text-center w-24">Selisih</th>
                <th class="px-4 py-3.5 text-center w-28">Predikat</th>
                <th class="px-4 py-3.5 text-center w-36">Status Rapor</th>
                <th class="px-4 py-3.5 text-center min-w-[160px]">Aksi Cepat</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-for="(student, idx) in displayedAdjustedStudents" :key="student.id" class="hover:bg-amber-50/20 transition-colors">
                <td class="px-4 py-3 text-center font-bold text-slate-400">{{ idx + 1 }}</td>
                <td class="px-4 py-3">
                  <div class="flex items-center gap-2">
                    <span class="font-bold text-slate-900 font-lexend">{{ student.name }}</span>
                    <span v-if="isMultiRombelExam && student.origin_class_name && student.origin_class_name !== '-'" class="px-1.5 py-0.5 rounded text-[9px] font-extrabold bg-teal-50 text-teal-700 border border-teal-200" :title="'Rombel Asal: ' + student.origin_class_name">
                      {{ student.origin_class_name }}
                    </span>
                  </div>
                  <div class="text-[10px] text-slate-400 font-mono">NISN: {{ student.nisn || '-' }} • {{ student.gender === 'L' ? 'Laki-laki' : 'Perempuan' }}</div>
                </td>
                <td class="px-4 py-3 text-center font-bold" :class="Number(student.total_score || 0) < activeExam.kkm ? 'text-rose-600' : 'text-slate-700'">
                  {{ student.total_score !== null ? student.total_score : '-' }}
                </td>

                <!-- Input Nilai Jadi Editable -->
                <td class="px-4 py-3 text-center bg-amber-50/40 border-x border-amber-200/60">
                  <div class="flex items-center justify-center">
                    <input
                      v-model.number="student.remedial_score"
                      type="number"
                      min="0"
                      max="100"
                      :placeholder="student.total_score !== null ? String(student.total_score) : '-'"
                      :class="[
                        (student.remedial_score && student.remedial_score >= activeExam.kkm) ? 'border-emerald-400 bg-emerald-50 text-emerald-900 font-black focus:ring-emerald-400' :
                        'border-slate-300 bg-white text-slate-800 font-bold focus:ring-teal-400'
                      ]"
                      class="w-20 border rounded-xl py-1.5 text-center text-sm font-lexend focus:ring-2 transition-all shadow-sm"
                      title="Ketik langsung nilai jadi yang diinginkan untuk siswa ini"
                    />
                  </div>
                </td>

                <!-- Selisih Kenaikan -->
                <td class="px-4 py-3 text-center">
                  <span
                    v-if="student.remedial_score !== null && student.remedial_score !== undefined && student.remedial_score !== '' && student.total_score !== null"
                    :class="(student.remedial_score - student.total_score) > 0 ? 'text-emerald-700 font-bold' : 'text-slate-400'"
                    class="text-xs"
                  >
                    {{ (student.remedial_score - student.total_score) > 0 ? `+${(student.remedial_score - student.total_score).toFixed(0)}` : '0' }}
                  </span>
                  <span v-else class="text-slate-400 text-xs">-</span>
                </td>

                <!-- Predikat Nilai Jadi -->
                <td class="px-4 py-3 text-center">
                  <span
                    v-if="student.remedial_score || student.total_score"
                    :class="getGradePredicate(student.remedial_score || student.total_score).color"
                    class="px-2.5 py-0.5 rounded-md text-[10px] font-black border uppercase tracking-wider"
                  >
                    {{ getGradePredicate(student.remedial_score || student.total_score).pred }} ({{ getGradePredicate(student.remedial_score || student.total_score).label }})
                  </span>
                  <span v-else class="text-slate-400">-</span>
                </td>

                <!-- Status Rapor (100% Tuntas jika Nilai Jadi >= KKM) -->
                <td class="px-4 py-3 text-center">
                  <span
                    v-if="(student.remedial_score && student.remedial_score >= activeExam.kkm) || (student.total_score >= activeExam.kkm)"
                    class="px-2.5 py-1 rounded-lg text-[10px] font-black uppercase tracking-wider border bg-emerald-50 text-emerald-700 border-emerald-200 shadow-2xs inline-block"
                  >
                    🟢 TUNTAS
                  </span>
                  <span
                    v-else-if="student.has_submitted || student.total_score !== null"
                    class="px-2.5 py-1 rounded-lg text-[10px] font-black uppercase tracking-wider border bg-rose-50 text-rose-700 border-rose-200 shadow-2xs inline-block"
                  >
                    🔴 BUTUH DONGKRAK
                  </span>
                  <span v-else class="text-slate-400 text-[10px] font-bold">BELUM UJIAN</span>
                </td>

                <!-- Aksi Cepat per Siswa -->
                <td class="px-4 py-3 text-center">
                  <div class="flex items-center justify-center gap-1.5">
                    <button
                      type="button"
                      @click="student.remedial_score = Math.max(Number(student.total_score || 0), activeExam.kkm)"
                      class="px-2 py-1 rounded-lg bg-emerald-100 hover:bg-emerald-200 text-emerald-800 text-[10px] font-black cursor-pointer transition-colors"
                      :title="`Set nilai jadi pas KKM (${activeExam.kkm}) jika di bawah KKM`"
                    >
                      KKM ({{ activeExam.kkm }})
                    </button>
                    <button
                      type="button"
                      @click="student.remedial_score = Math.min(100, (Number(student.remedial_score || student.total_score || 0) + 5))"
                      class="px-2 py-1 rounded-lg bg-teal-100 hover:bg-teal-200 text-teal-800 text-[10px] font-black cursor-pointer transition-colors"
                      title="Tambah +5 poin"
                    >
                      +5
                    </button>
                    <button
                      type="button"
                      @click="student.remedial_score = student.total_score"
                      class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 text-[10px] font-bold cursor-pointer transition-colors"
                      title="Kembalikan ke nilai asli"
                    >
                      Asli
                    </button>
                  </div>
                </td>
              </tr>
              <tr v-if="displayedAdjustedStudents.length === 0">
                <td colspan="8" class="px-4 py-10 text-center text-xs font-bold text-slate-500">
                  Tidak ada siswa yang sesuai dengan pencarian "{{ studentSearchQuery }}".
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- SUB-TAB 3: ANALISIS BUTIR SOAL -->
      <div v-if="activeTab === 'analysis'" class="bg-white rounded-2xl sm:rounded-[2rem] p-3.5 sm:p-6 shadow-sm border border-slate-100 space-y-6">
        <!-- Header & Action Bar -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-100">
          <div>
            <div class="flex items-center gap-2">
              <span class="w-9 h-9 rounded-xl bg-teal-600 text-white flex items-center justify-center shadow-md shadow-teal-600/20">
                <BarChart2 class="w-5 h-5" />
              </span>
              <div>
                <h2 class="text-base font-black text-slate-800 font-lexend uppercase tracking-wider">
                  Analisis Butir Soal & Daya Serap Kelas
                </h2>
                <p class="text-xs text-slate-500 font-medium">
                  Visualisasi persentase ketercapaian kompetensi per nomor butir soal, daya pembeda, dan indeks kesukaran untuk kelas <strong class="text-slate-800">{{ activeExam.class_room?.name }}</strong>.
                </p>
              </div>
            </div>
          </div>

          <div class="flex items-center gap-2 flex-wrap">
            <button
              @click="openAnalysisPrintModal"
              type="button"
              class="px-4 py-2.5 bg-teal-600 hover:bg-teal-700 active:scale-95 text-white font-bold rounded-xl text-xs transition-all shadow-md shadow-teal-600/20 flex items-center gap-2 cursor-pointer"
            >
              <Printer class="w-4 h-4" />
              <span>Cetak Laporan & Grafik</span>
            </button>
            <button
              @click="fetchAnalysis"
              type="button"
              class="px-3.5 py-2.5 bg-slate-100 hover:bg-slate-200 active:scale-95 text-slate-700 font-bold rounded-xl text-xs transition-colors flex items-center gap-1.5 cursor-pointer"
              title="Muat ulang data analisis terbaru"
            >
              <RotateCcw class="w-4 h-4" />
              <span>Segarkan</span>
            </button>
          </div>
        </div>

        <!-- Analysis Summary Cards -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4" v-if="analysisData?.summary">
          <div class="p-4 rounded-2xl bg-slate-50 border border-slate-150 shadow-sm">
            <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Rata-rata Kelas</span>
            <div class="text-2xl font-black text-teal-700 font-lexend mt-0.5">{{ analysisData.summary.avg_score }}</div>
          </div>
          <div class="p-4 rounded-2xl bg-slate-50 border border-slate-150 shadow-sm">
            <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Nilai Tertinggi / Terendah</span>
            <div class="text-2xl font-black text-slate-800 font-lexend mt-0.5">{{ analysisData.summary.max_score }} / {{ analysisData.summary.min_score }}</div>
          </div>
          <div class="p-4 rounded-2xl bg-slate-50 border border-slate-150 shadow-sm">
            <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Siswa Tuntas / Remedial</span>
            <div class="text-2xl font-black text-emerald-600 font-lexend mt-0.5">{{ analysisData.summary.passed_count }} / {{ analysisData.summary.remedial_count }}</div>
          </div>
          <div class="p-4 rounded-2xl bg-slate-50 border border-slate-150 shadow-sm">
            <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Tingkat Ketuntasan</span>
            <div class="text-2xl font-black text-blue-600 font-lexend mt-0.5">{{ analysisData.summary.pass_percentage }}%</div>
          </div>
        </div>

        <!-- VISUAL GRAFIK DAYA SERAP BUTIR SOAL -->
        <div class="bg-slate-50/80 rounded-3xl p-5 sm:p-6 border border-slate-200/80 space-y-4">
          <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div>
              <div class="flex items-center gap-2">
                <h3 class="text-xs font-black text-slate-800 uppercase tracking-wider font-lexend">
                  Grafik Daya Serap & Ketercapaian per Butir Soal (% Benar)
                </h3>
                <span class="px-2 py-0.5 rounded-full bg-teal-100 text-teal-800 text-[10px] font-bold">
                  {{ analysisQuestions.length }} Butir Soal
                </span>
              </div>
              <p class="text-[11px] text-slate-500 font-medium mt-0.5">
                Tinggi batang menunjukkan persentase siswa yang berhasil menjawab benar pada setiap butir soal.
              </p>
            </div>

            <!-- Filter Kategori Kesukaran -->
            <div class="flex items-center gap-1 bg-white p-1 rounded-xl border border-slate-200 shadow-sm text-xs font-bold">
              <button
                type="button"
                @click="analysisDifficultyFilter = 'all'"
                :class="analysisDifficultyFilter === 'all' ? 'bg-teal-600 text-white' : 'text-slate-600 hover:text-slate-900'"
                class="px-2.5 py-1 rounded-lg transition-colors cursor-pointer"
              >
                Semua ({{ analysisQuestions.length }})
              </button>
              <button
                type="button"
                @click="analysisDifficultyFilter = 'Mudah'"
                :class="analysisDifficultyFilter === 'Mudah' ? 'bg-emerald-600 text-white' : 'text-slate-600 hover:text-slate-900'"
                class="px-2.5 py-1 rounded-lg transition-colors cursor-pointer flex items-center gap-1"
              >
                <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                <span>Mudah ({{ difficultyDistribution.mudah }})</span>
              </button>
              <button
                type="button"
                @click="analysisDifficultyFilter = 'Sedang'"
                :class="analysisDifficultyFilter === 'Sedang' ? 'bg-amber-500 text-white' : 'text-slate-600 hover:text-slate-900'"
                class="px-2.5 py-1 rounded-lg transition-colors cursor-pointer flex items-center gap-1"
              >
                <span class="w-2 h-2 rounded-full bg-amber-300"></span>
                <span>Sedang ({{ difficultyDistribution.sedang }})</span>
              </button>
              <button
                type="button"
                @click="analysisDifficultyFilter = 'Sukar'"
                :class="analysisDifficultyFilter === 'Sukar' ? 'bg-rose-600 text-white' : 'text-slate-600 hover:text-slate-900'"
                class="px-2.5 py-1 rounded-lg transition-colors cursor-pointer flex items-center gap-1"
              >
                <span class="w-2 h-2 rounded-full bg-rose-300"></span>
                <span>Sukar ({{ difficultyDistribution.sukar }})</span>
              </button>
            </div>
          </div>

          <!-- Chart Board with Y-Axis & Reference Threshold Lines -->
          <div class="relative bg-white rounded-2xl p-4 sm:p-6 border border-slate-200 shadow-sm overflow-hidden">
            <!-- Reference Lines -->
            <div class="absolute inset-x-12 sm:inset-x-16 top-6 bottom-14 pointer-events-none flex flex-col justify-between">
              <!-- 100% -->
              <div class="border-b border-slate-200/80 w-full relative">
                <span class="absolute -left-10 sm:-left-12 -top-2.5 text-[10px] font-bold text-slate-400">100%</span>
              </div>
              <!-- 75% -->
              <div class="border-b border-dashed border-slate-200 w-full relative">
                <span class="absolute -left-10 sm:-left-12 -top-2.5 text-[10px] font-bold text-slate-400">75%</span>
              </div>
              <!-- 70% Batas Mudah -->
              <div class="border-b-2 border-dashed border-emerald-400/80 w-full relative">
                <span class="hidden sm:inline absolute right-2 -top-2.5 text-[9px] font-black uppercase text-emerald-700 bg-emerald-50 px-1.5 py-0.2 rounded border border-emerald-200">
                  Batas Mudah (&ge; 70%)
                </span>
              </div>
              <!-- 50% -->
              <div class="border-b border-dashed border-slate-200 w-full relative">
                <span class="absolute -left-10 sm:-left-12 -top-2.5 text-[10px] font-bold text-slate-400">50%</span>
              </div>
              <!-- 30% Batas Sukar -->
              <div class="border-b-2 border-dashed border-rose-400/80 w-full relative">
                <span class="hidden sm:inline absolute right-2 -top-2.5 text-[9px] font-black uppercase text-rose-700 bg-rose-50 px-1.5 py-0.2 rounded border border-rose-200">
                  Batas Sukar / Remedial (&le; 30%)
                </span>
              </div>
              <!-- 25% -->
              <div class="border-b border-dashed border-slate-200 w-full relative">
                <span class="absolute -left-10 sm:-left-12 -top-2.5 text-[10px] font-bold text-slate-400">25%</span>
              </div>
              <!-- 0% -->
              <div class="border-b-2 border-slate-300 w-full relative">
                <span class="absolute -left-10 sm:-left-12 -top-2.5 text-[10px] font-bold text-slate-400">0%</span>
              </div>
            </div>

            <!-- Scrollable Bars Container -->
            <div class="overflow-x-auto pb-2 pl-10 sm:pl-12">
              <div class="min-w-full flex items-end gap-2 sm:gap-3 h-64 pt-6 pb-2 px-2">
                <div
                  v-for="qa in filteredAnalysisQuestions"
                  :key="qa.question_number"
                  class="flex flex-col items-center flex-1 min-w-[36px] max-w-[56px] h-full justify-end group relative cursor-pointer"
                >
                  <!-- Percentage label -->
                  <span
                    class="text-[10px] font-black mb-1 transition-transform group-hover:-translate-y-1"
                    :class="[
                      qa.difficulty_index >= 0.70 ? 'text-emerald-700' :
                      qa.difficulty_index >= 0.30 ? 'text-amber-700' : 'text-rose-700'
                    ]"
                  >
                    {{ Math.round(qa.difficulty_index * 100) }}%
                  </span>

                  <!-- Bar Element -->
                  <div class="w-full bg-slate-100 rounded-t-lg h-full flex items-end overflow-hidden p-0.5 shadow-inner">
                    <div
                      class="w-full rounded-t-md transition-all duration-300 group-hover:brightness-110 shadow"
                      :class="[
                        qa.difficulty_index >= 0.70 ? 'bg-gradient-to-t from-emerald-600 to-emerald-400' :
                        qa.difficulty_index >= 0.30 ? 'bg-gradient-to-t from-amber-500 to-amber-400' :
                        'bg-gradient-to-t from-rose-600 to-rose-400'
                      ]"
                      :style="{ height: Math.max(8, Math.round(qa.difficulty_index * 100)) + '%' }"
                    ></div>
                  </div>

                  <!-- X-Axis Labels -->
                  <div class="mt-2 text-center">
                    <span class="block text-[11px] font-black text-slate-800 font-lexend">
                      #{{ qa.question_number }}
                    </span>
                    <span class="block text-[9px] font-bold text-slate-400">
                      {{ qa.correct_answer || '-' }}
                    </span>
                  </div>

                  <!-- Detailed Tooltip Hover Popup -->
                  <div class="absolute bottom-full mb-3 hidden group-hover:flex flex-col z-30 bg-slate-900 text-white rounded-xl p-3 text-[10px] shadow-2xl w-44 pointer-events-none -left-1/2">
                    <div class="font-black text-xs border-b border-slate-700 pb-1 mb-1 text-emerald-400">
                      Soal No. {{ qa.question_number }} ({{ questionTypeLabel(qa.question_type) }})
                    </div>
                    <div class="flex justify-between py-0.5">
                      <span class="text-slate-400">Kunci Jawaban:</span>
                      <strong class="text-white">{{ qa.correct_answer || '-' }}</strong>
                    </div>
                    <div class="flex justify-between py-0.5">
                      <span class="text-slate-400">Siswa Benar:</span>
                      <strong class="text-emerald-400">{{ qa.correct_count }} Siswa ({{ Math.round(qa.difficulty_index * 100) }}%)</strong>
                    </div>
                    <div class="flex justify-between py-0.5">
                      <span class="text-slate-400">Siswa Salah:</span>
                      <strong class="text-rose-400">{{ qa.wrong_count }} Siswa</strong>
                    </div>
                    <div class="flex justify-between py-0.5">
                      <span class="text-slate-400">Tingkat Kesukaran:</span>
                      <strong :class="qa.difficulty_index >= 0.7 ? 'text-emerald-300' : (qa.difficulty_index >= 0.3 ? 'text-amber-300' : 'text-rose-300')">
                        {{ qa.difficulty_category }} (P: {{ qa.difficulty_index }})
                      </strong>
                    </div>
                    <div class="flex justify-between py-0.5">
                      <span class="text-slate-400">Daya Pembeda:</span>
                      <strong class="text-teal-300">{{ qa.discrimination_category }} (D: {{ qa.discrimination_index }})</strong>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Bottom Legend & Summary Alerts -->
          <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-1 text-xs">
            <div class="p-3 bg-emerald-50/80 border border-emerald-200 rounded-2xl flex items-center gap-3">
              <span class="w-4 h-4 rounded-full bg-emerald-500 flex-shrink-0 shadow"></span>
              <div>
                <strong class="text-emerald-900 font-bold block">Soal Mudah ({{ difficultyDistribution.mudah }} Soal / {{ difficultyDistribution.mudahPct }}%)</strong>
                <span class="text-[11px] text-emerald-700">Daya serap tinggi (&ge; 70% siswa menjawab benar)</span>
              </div>
            </div>

            <div class="p-3 bg-amber-50/80 border border-amber-200 rounded-2xl flex items-center gap-3">
              <span class="w-4 h-4 rounded-full bg-amber-400 flex-shrink-0 shadow"></span>
              <div>
                <strong class="text-amber-900 font-bold block">Soal Sedang ({{ difficultyDistribution.sedang }} Soal / {{ difficultyDistribution.sedangPct }}%)</strong>
                <span class="text-[11px] text-amber-700">Tingkat kesulitan ideal (30% - 70% siswa menjawab benar)</span>
              </div>
            </div>

            <div class="p-3 bg-rose-50/80 border border-rose-200 rounded-2xl flex items-center gap-3">
              <span class="w-4 h-4 rounded-full bg-rose-500 flex-shrink-0 shadow"></span>
              <div>
                <strong class="text-rose-900 font-bold block">Soal Sukar ({{ difficultyDistribution.sukar }} Soal / {{ difficultyDistribution.sukarPct }}%)</strong>
                <span class="text-[11px] text-rose-700">Daya serap rendah (&le; 30% siswa menjawab benar)</span>
              </div>
            </div>
          </div>

          <!-- Remedial Highlight Box -->
          <div v-if="difficultyDistribution.hardQuestions.length > 0" class="p-4 bg-rose-100/70 border border-rose-200 text-rose-900 rounded-2xl text-xs flex items-start gap-3">
            <AlertCircle class="w-5 h-5 text-rose-600 flex-shrink-0 mt-0.5" />
            <div>
              <strong class="font-bold block text-rose-950">Catatan Tindak Lanjut Guru (Perlu Remedial Klasikal):</strong>
              <p class="mt-0.5 text-rose-800">
                Terdapat <strong>{{ difficultyDistribution.hardQuestions.length }} butir soal</strong> dengan tingkat kesukaran tinggi (Nomor: <strong class="font-black underline">{{ difficultyDistribution.hardQuestions.map(n => '#' + n).join(', ') }}</strong>) di mana sebagian besar siswa menjawab salah. Disarankan butir soal ini dibahas kembali dalam remedial klasikal sebelum melanjutkan ke materi berikutnya.
              </p>
            </div>
          </div>
        </div>

        <!-- Questions Difficulty Breakdown -->
        <div class="space-y-4">
          <h3 class="text-xs font-black text-slate-800 uppercase tracking-wider font-lexend">Rincian Butir Soal & Pilihan Pengecoh</h3>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div
              v-for="qa in filteredAnalysisQuestions"
              :key="qa.question_number"
              class="p-4 rounded-2xl border border-slate-150 bg-slate-50/60 space-y-3"
            >
              <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                  <span class="w-7 h-7 rounded-lg bg-teal-600 text-white font-black text-xs flex items-center justify-center font-lexend">
                    {{ qa.question_number }}
                  </span>
                  <span class="text-xs font-bold text-slate-700">Kunci: <strong class="text-teal-700">{{ qa.correct_answer || '-' }}</strong></span>
                  <span class="text-[10px] text-slate-400 font-semibold">({{ questionTypeLabel(qa.question_type) }})</span>
                </div>

                <div class="flex items-center gap-1.5">
                  <span
                    :class="[
                      qa.difficulty_category === 'Mudah' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' :
                      qa.difficulty_category === 'Sedang' ? 'bg-amber-50 text-amber-700 border-amber-200' :
                      'bg-rose-50 text-rose-700 border-rose-200'
                    ]"
                    class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold border"
                  >
                    {{ qa.difficulty_category }} (P: {{ qa.difficulty_index }})
                  </span>
                </div>
              </div>

              <!-- Progress bar of correct vs wrong -->
              <div class="space-y-1">
                <div class="flex justify-between text-[11px] font-bold">
                  <span class="text-emerald-700">Benar: {{ qa.correct_count }} Siswa ({{ Math.round(qa.difficulty_index * 100) }}%)</span>
                  <span class="text-rose-700">Salah: {{ qa.wrong_count }} Siswa</span>
                </div>
                <div class="w-full bg-rose-200 h-2 rounded-full overflow-hidden flex">
                  <div class="bg-emerald-500 h-full" :style="{ width: (qa.difficulty_index * 100) + '%' }"></div>
                </div>
              </div>

              <!-- Option distribution -->
              <div class="flex items-center gap-1.5 text-[10px] font-bold text-slate-500 pt-1 border-t border-slate-200/60 flex-wrap">
                <span class="text-slate-400">Pilihan:</span>
                <span v-for="(cnt, opt) in qa.options" :key="opt" class="px-1.5 py-0.5 rounded bg-white border border-slate-200 font-mono">
                  {{ opt }}: {{ cnt }}
                </span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- SUB-TAB 4: SINKRONISASI NILAI & EKSPOR -->
      <div v-if="activeTab === 'integration'" class="bg-white rounded-2xl sm:rounded-[2rem] p-3.5 sm:p-6 shadow-sm border border-slate-100 space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
          <!-- 1-Click Sync to Grades -->
          <div class="p-6 rounded-3xl bg-indigo-50/60 border border-indigo-100 space-y-4 flex flex-col justify-between">
            <div class="space-y-4">
              <div class="w-10 h-10 rounded-2xl bg-indigo-600 text-white flex items-center justify-center shadow-md shadow-indigo-600/20">
                <Send class="w-5 h-5" />
              </div>
              <div>
                <h3 class="text-sm font-black text-indigo-950 font-lexend uppercase tracking-wider">Sinkronkan ke Buku Nilai / Rapor</h3>
                <p class="text-xs text-indigo-700 mt-1 font-medium">Kirim nilai hasil koreksi ujian ini secara otomatis ke modul Nilai Siswa (Gradebook) tanpa perlu menginput ulang secara manual.</p>
              </div>
            </div>

            <button
              @click="syncToGrades"
              :disabled="syncingGrades"
              class="w-full py-3 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-2xl text-xs transition-all shadow-md shadow-indigo-600/20 flex items-center justify-center gap-2 cursor-pointer disabled:opacity-50"
            >
              <CheckCircle2 class="w-4 h-4" />
              <span>{{ syncingGrades ? 'Sedang Menyinkronkan...' : '1-Klik Kirim ke Buku Nilai' }}</span>
            </button>
          </div>

          <!-- Download Excel Report -->
          <div class="p-6 rounded-3xl bg-teal-50/60 border border-teal-100 space-y-4 flex flex-col justify-between">
            <div class="space-y-4">
              <div class="w-10 h-10 rounded-2xl bg-teal-600 text-white flex items-center justify-center shadow-md shadow-teal-600/20">
                <FileSpreadsheet class="w-5 h-5" />
              </div>
              <div>
                <h3 class="text-sm font-black text-teal-950 font-lexend uppercase tracking-wider">Download Rekap Nilai (Excel)</h3>
                <p class="text-xs text-teal-700 mt-1 font-medium">Unduh laporan lengkap berisikan daftar siswa, jawaban per nomor, perolehan nilai, serta status kelulusan dalam format file Excel (.xlsx).</p>
              </div>
            </div>

            <button
              @click="downloadExcel(activeExam.id)"
              class="w-full py-3 bg-teal-600 hover:bg-teal-700 text-white font-bold rounded-2xl text-xs transition-all shadow-md shadow-teal-600/20 flex items-center justify-center gap-2 cursor-pointer"
            >
              <Download class="w-4 h-4" />
              <span>Unduh Rekap Nilai Excel</span>
            </button>
          </div>

          <!-- Print Assessment Recap Sheet (Konsep 1) -->
          <div class="p-6 rounded-3xl bg-emerald-50/60 border border-emerald-100 space-y-4 flex flex-col justify-between">
            <div class="space-y-4">
              <div class="w-10 h-10 rounded-2xl bg-emerald-600 text-white flex items-center justify-center shadow-md shadow-emerald-600/20">
                <Printer class="w-5 h-5" />
              </div>
              <div>
                <h3 class="text-sm font-black text-emerald-950 font-lexend uppercase tracking-wider">Cetak & Ekspor Rekap Capaian</h3>
                <p class="text-xs text-emerald-700 mt-1 font-medium">Cetak lembar rekapitulasi nilai kolektif 1 kelas dengan rincian perolehan per bentuk soal, status KKM/KKTP, dan tanda tangan resmi ke PDF atau Word.</p>
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
              <button
                @click="openPrintPreview"
                type="button"
                class="py-3 px-3 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-2xl text-xs transition-all shadow-md shadow-emerald-600/20 flex items-center justify-center gap-1.5 cursor-pointer"
              >
                <Printer class="w-4 h-4" />
                <span>Buka Lembar Cetak</span>
              </button>
              <button
                @click="exportToWord"
                type="button"
                class="py-3 px-3 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-2xl text-xs transition-all shadow-md shadow-blue-600/20 flex items-center justify-center gap-1.5 cursor-pointer"
                title="Unduh langsung dokumen Microsoft Word (.doc) dalam format lanskap resmi"
              >
                <FileText class="w-4 h-4" />
                <span>Unduh Word (.doc)</span>
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- CREATE EXAM MODAL -->
    <div v-if="showCreateModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 sm:p-6">
      <div class="bg-white rounded-[2.5rem] shadow-2xl w-full max-w-2xl overflow-hidden border border-slate-100 transform transition-all">
        <div class="px-8 py-6 border-b border-slate-100 flex justify-between items-center bg-slate-50/50">
          <div>
            <h2 class="text-lg font-black text-slate-800 font-lexend uppercase tracking-wider">
              {{ isEditingExam ? 'Edit Informasi Paket Ujian' : 'Buat Paket Ujian Baru' }}
            </h2>
            <p class="text-xs text-slate-400 font-medium mt-0.5">
              {{ isEditingExam ? 'Perbarui judul, kelas, mata pelajaran, KKM, atau bobot penilaian ujian.' : 'Tentukan kelas, mata pelajaran, jumlah soal, dan bobot penilaian.' }}
            </p>
          </div>
          <button @click="showCreateModal = false" class="w-9 h-9 flex items-center justify-center rounded-full bg-white text-slate-400 hover:text-slate-800 hover:bg-slate-100 transition-colors border border-slate-100 shadow-sm cursor-pointer">
            <X class="w-4 h-4" />
          </button>
        </div>

        <form @submit.prevent="handleExamFormSubmit" class="p-8 space-y-4 max-h-[75vh] overflow-y-auto">
          <!-- Title -->
          <div class="space-y-1.5">
            <label class="block text-xs font-black text-slate-700 uppercase tracking-wider">Judul Paket Ujian *</label>
            <input
              v-model="examForm.title"
              type="text"
              required
              placeholder="Contoh: ASTS Ganjil - IPA Terpadu Kelas 7"
              class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs font-bold text-slate-800 focus:ring-2 focus:ring-teal-400"
            />
          </div>

          <!-- Class & Subject -->
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="space-y-1.5">
              <label class="block text-xs font-black text-slate-700 uppercase tracking-wider">Kelas *</label>
              <select v-model="examForm.class_room_id" @change="onExamSubjectChange" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs font-bold text-slate-800 focus:ring-2 focus:ring-teal-400">
                <option value="">-- Pilih Kelas --</option>
                <optgroup v-if="lokalClasses.length > 0" label="📍 Kelompok / Kelas Lokal">
                  <option v-for="c in lokalClasses" :key="'modal-l-' + c.id" :value="c.id">
                    {{ formatClassOptionLabel(c, true) }}
                  </option>
                </optgroup>
                <optgroup v-if="utamaClasses.length > 0" label="🏫 Rombel Utama (Reguler)">
                  <option v-for="c in utamaClasses" :key="'modal-u-' + c.id" :value="c.id">
                    {{ formatClassOptionLabel(c, false) }}
                  </option>
                </optgroup>
              </select>
            </div>

            <div class="space-y-1.5">
              <label class="block text-xs font-black text-slate-700 uppercase tracking-wider">Mata Pelajaran *</label>
              <select v-model="examForm.subject_id" @change="onExamSubjectChange" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs font-bold text-slate-800 focus:ring-2 focus:ring-teal-400">
                <option value="">-- Pilih Mata Pelajaran --</option>
                <option v-for="s in subjects" :key="s.id" :value="s.id">{{ s.name }} (KKM{{ selectedGradeKey ? ' Tkt ' + selectedGradeKey : '' }}: {{ getSubjectKkmForSelectedClass(s) }})</option>
              </select>
            </div>
          </div>

          <!-- Exam Type & Semester -->
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="space-y-1.5">
              <label class="block text-xs font-black text-slate-700 uppercase tracking-wider">Jenis Ujian *</label>
              <select v-model="examForm.exam_type" required :disabled="isEditingExam && isExamTypeLocked(examForm.exam_type)" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs font-bold text-slate-800 focus:ring-2 focus:ring-teal-400 disabled:opacity-60">
                <option value="uh" :disabled="isExamTypeLocked('uh')">Penilaian Harian (UH){{ isExamTypeLocked('uh') ? ' (🔒 Dikunci Kurikulum)' : '' }}</option>
                <option value="sts" :disabled="isExamTypeLocked('sts')">Asesmen Sumatif Tengah Semester (ASTS){{ isExamTypeLocked('sts') ? ' (🔒 Dikunci Kurikulum)' : '' }}</option>
                <option value="sas" :disabled="isExamTypeLocked('sas')">Asesmen Sumatif Akhir Semester (ASAS){{ isExamTypeLocked('sas') ? ' (🔒 Dikunci Kurikulum)' : '' }}</option>
                <option value="pat" :disabled="isExamTypeLocked('pat')">Penilaian Akhir Tahun (PAT){{ isExamTypeLocked('pat') ? ' (🔒 Dikunci Kurikulum)' : '' }}</option>
                <option value="am" :disabled="isExamTypeLocked('am')">Asesmen Madrasah (AM){{ isExamTypeLocked('am') ? ' (🔒 Dikunci Kurikulum)' : '' }}</option>
                <option value="quiz" :disabled="isExamTypeLocked('quiz')">Kuis / Latihan{{ isExamTypeLocked('quiz') ? ' (🔒 Dikunci Kurikulum)' : '' }}</option>
              </select>
            </div>

            <div class="space-y-1.5">
              <label class="block text-xs font-black text-slate-700 uppercase tracking-wider">Semester *</label>
              <select v-model="examForm.semester" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs font-bold text-slate-800 focus:ring-2 focus:ring-teal-400">
                <option value="ganjil">Semester Ganjil</option>
                <option value="genap">Semester Genap</option>
              </select>
            </div>
          </div>

          <!-- Question Composition Breakdown (Custom per Tipe Soal) -->
          <div v-if="isEditingExam" class="p-4 bg-teal-50/70 border border-teal-200 rounded-3xl space-y-2.5">
            <div class="flex items-start gap-3">
              <Sliders class="w-5 h-5 text-teal-600 flex-shrink-0 mt-0.5" />
              <div class="text-xs text-teal-900 font-medium leading-relaxed">
                Paket ujian ini memiliki total <strong>{{ examForm.total_questions }} butir soal</strong>
                ({{ (examForm.total_questions - (examForm.essay_count || 0)) }} Butir Objektif + {{ examForm.essay_count || 0 }} Butir Uraian).
              </div>
            </div>

            <!-- Warning jika tidak ada butir uraian tapi bobot uraian diset > 0 -->
            <div v-if="(examForm.essay_count || 0) === 0" class="p-3 bg-amber-50 border border-amber-200 rounded-2xl flex items-start gap-2.5">
              <Info class="w-4 h-4 text-amber-600 flex-shrink-0 mt-0.5" />
              <div class="text-[11px] text-amber-800 leading-snug font-medium">
                <strong>Catatan Penting:</strong> Paket ujian ini <strong>belum memiliki butir soal Uraian/Essay</strong>. Seluruh nilai siswa saat ini dihitung <strong>100% dari Soal Objektif</strong> agar nilai tidak berkurang. Bobot uraian akan aktif otomatis jika guru menambahkan nomor bertipe uraian di tab <em>Kunci Jawaban</em>.
              </div>
            </div>
            <div v-else class="p-3 bg-emerald-50 border border-emerald-200 rounded-2xl flex items-start gap-2.5">
              <CheckCircle2 class="w-4 h-4 text-emerald-600 flex-shrink-0 mt-0.5" />
              <div class="text-[11px] text-emerald-800 leading-snug font-medium">
                Paket memiliki <strong>{{ examForm.essay_count }} butir soal uraian</strong>. Pembagian bobot <strong>Objektif {{ examForm.pg_weight }}% : Uraian {{ examForm.essay_weight }}%</strong> akan langsung menghitung ulang nilai seluruh siswa saat disimpan.
              </div>
            </div>
          </div>
          <div v-else class="p-5 bg-slate-50/80 border border-slate-200 rounded-3xl space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
              <div>
                <label class="block text-xs font-black text-slate-800 uppercase tracking-wider">🎯 Komposisi Bentuk Soal Sesuai Kebutuhan Mapel</label>
                <p class="text-[11px] text-slate-500 font-medium">Tentukan jumlah butir soal untuk tiap tipe yang diinginkan guru mapel.</p>
              </div>
              
              <!-- Quick Presets -->
              <div class="flex items-center gap-1.5 flex-wrap">
                <button
                  type="button"
                  @click="applyModalPreset('pg20')"
                  class="px-2.5 py-1 text-[10px] font-bold rounded-lg border bg-white hover:bg-slate-100 text-slate-700 border-slate-200 shadow-2xs cursor-pointer"
                >
                  20 PG
                </button>
                <button
                  type="button"
                  @click="applyModalPreset('pg_essay')"
                  class="px-2.5 py-1 text-[10px] font-bold rounded-lg border bg-white hover:bg-slate-100 text-slate-700 border-slate-200 shadow-2xs cursor-pointer"
                >
                  15 PG + 5 Uraian
                </button>
                <button
                  type="button"
                  @click="applyModalPreset('akmi')"
                  class="px-2.5 py-1 text-[10px] font-bold rounded-lg border bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border-indigo-200 shadow-2xs cursor-pointer"
                >
                  ⭐ Standar AKMI / AM
                </button>
              </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 text-[10px] text-slate-500">
              <span>Urutan kartu di bawah menentukan urutan nomor soal (geser kartu atau klik &larr;/&rarr; agar mis. Menjodohkan sebelum Benar/Salah).</span>
              <button
                type="button"
                @click="resetCorrectionTypeOrder"
                class="px-2 py-0.5 rounded-lg bg-white hover:bg-slate-100 text-slate-600 border border-slate-200 font-bold cursor-pointer"
              >
                Reset Urutan
              </button>
            </div>

            <!-- 7 Question Type Counter Cards Grid (Reorderable) -->
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
              <div
                v-for="(ct, ctIdx) in correctionTypes"
                :key="ct.key"
                draggable="true"
                @dragstart="onCorrectionTypeDragStart(ctIdx)"
                @dragover.prevent="onCorrectionTypeDragOver(ctIdx)"
                @drop.prevent="onCorrectionTypeDrop(ctIdx)"
                @dragend="onCorrectionTypeDragEnd"
                class="p-3 bg-white rounded-2xl border space-y-1.5 text-center shadow-2xs flex flex-col justify-between transition"
                :class="[
                  ct.borderClass,
                  ct.colSpanClass || '',
                  dragOverCorrectionTypeIdx === ctIdx ? 'ring-2 ring-teal-400 bg-teal-50/30' : '',
                  draggedCorrectionTypeIdx === ctIdx ? 'opacity-60' : ''
                ]"
              >
                <div class="space-y-1">
                  <div class="flex items-center justify-between gap-1">
                    <button
                      type="button"
                      @click="moveCorrectionType(ctIdx, -1)"
                      :disabled="ctIdx === 0"
                      class="w-5 h-5 rounded-md bg-slate-100 hover:bg-slate-200 disabled:opacity-30 text-[10px] font-bold text-slate-600 cursor-pointer disabled:cursor-not-allowed"
                      title="Geser urutan lebih awal"
                    >&larr;</button>
                    <span class="text-[9px] font-bold text-slate-400 cursor-grab select-none" title="Geser kartu untuk ubah urutan">
                      #{{ ctIdx + 1 }}{{ correctionTypeRanges[ct.key] ? ` &bull; ${correctionTypeRanges[ct.key]}` : '' }}
                    </span>
                    <button
                      type="button"
                      @click="moveCorrectionType(ctIdx, 1)"
                      :disabled="ctIdx === correctionTypes.length - 1"
                      class="w-5 h-5 rounded-md bg-slate-100 hover:bg-slate-200 disabled:opacity-30 text-[10px] font-bold text-slate-600 cursor-pointer disabled:cursor-not-allowed"
                      title="Geser urutan lebih akhir"
                    >&rarr;</button>
                  </div>
                  <span class="block text-[10px] font-black uppercase" :class="ct.titleClass">{{ ct.label }}</span>
                </div>
                <div class="grid grid-cols-2 gap-1.5 pt-1">
                  <div>
                    <label class="text-[9px] font-bold text-slate-500 uppercase block">Jumlah</label>
                    <input
                      v-model.number="examForm[ct.countField]"
                      @input="onPointOrCountChange"
                      type="number"
                      min="0"
                      :max="ct.maxCount"
                      class="w-full bg-slate-50 border border-slate-200 rounded-xl py-1 text-center text-xs font-black text-slate-800 focus:ring-2 focus:ring-teal-400"
                    />
                  </div>
                  <div>
                    <label class="text-[9px] font-bold text-slate-500 uppercase block">{{ ct.pointLabel }}</label>
                    <input
                      v-model.number="examForm[ct.pointField]"
                      @input="onPointOrCountChange"
                      type="number"
                      min="0.01"
                      step="any"
                      max="100"
                      class="w-full bg-slate-50 border border-slate-200 rounded-xl py-1 text-center text-xs font-black focus:ring-2 focus:ring-teal-400"
                      :class="ct.pointClass"
                    />
                  </div>
                </div>
                <div v-if="examForm[ct.countField] > 0 && typeWeightMap[ct.key]" class="text-[10px] font-bold rounded-lg py-0.5 px-1 border" :class="ct.badgeClass">
                  {{ typeWeightMap[ct.key].totalPoints }} pt &bull; {{ typeWeightMap[ct.key].effectivePercent }}% nilai
                </div>
              </div>
            </div>

            <!-- Per-Question Custom Essay Scores Panel (when essay_count > 0) -->
            <div v-if="(Number(examForm.essay_count) || 0) > 0" class="p-3.5 rounded-2xl bg-amber-50/70 border border-amber-200/90 space-y-2.5">
              <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                  <span class="text-xs font-black text-amber-900 flex items-center gap-1.5">
                    ✍️ Skor Maksimal Uraian / Essay Per Nomor
                  </span>
                  <p class="text-[10px] text-amber-800/80 mt-0.5">
                    Aktifkan jika tiap nomor soal uraian memiliki skor maksimal berbeda-beda (contoh: 6, 10, 10, 8, 6 = 40 pt).
                  </p>
                </div>
                <button
                  v-if="!isEditingExam"
                  type="button"
                  @click="toggleCustomEssayScores"
                  class="px-3 py-1.5 rounded-xl text-[11px] font-bold border transition-all cursor-pointer shrink-0"
                  :class="useCustomEssayScores
                    ? 'bg-amber-600 text-white border-amber-600 shadow-xs'
                    : 'bg-white text-amber-800 border-amber-300 hover:bg-amber-100'"
                >
                  {{ useCustomEssayScores ? '✓ Pakai Skor Berbeda Per Soal' : 'Atur Skor Berbeda Per Soal' }}
                </button>
              </div>

              <div v-if="useCustomEssayScores" class="space-y-2 pt-1">
                <div class="grid grid-cols-3 sm:grid-cols-5 md:grid-cols-6 gap-2">
                  <div
                    v-for="(_, eIdx) in essayCustomScores"
                    :key="'essay-custom-' + eIdx"
                    class="bg-white rounded-xl border border-amber-200 p-2 text-center space-y-1"
                  >
                    <label class="block text-[10px] font-black text-amber-800">
                      No. {{ essayStartNumber + eIdx }}
                    </label>
                    <input
                      v-model.number="essayCustomScores[eIdx]"
                      @input="onCustomEssayScoreInput"
                      :readonly="isEditingExam"
                      type="number"
                      min="0.5"
                      step="any"
                      max="100"
                      class="w-full border border-amber-200 rounded-lg py-1 text-center text-xs font-black text-amber-900 focus:ring-2 focus:ring-amber-400"
                      :class="isEditingExam ? 'bg-slate-100 cursor-not-allowed' : 'bg-amber-50/50'"
                    />
                  </div>
                </div>
                <div class="flex items-center justify-between text-[11px] font-bold text-amber-900">
                  <span>
                    {{ isEditingExam ? 'Untuk mengubah skor per nomor pada paket yang sudah dibuat, gunakan tab Kunci & Bobot.' : 'Total skor essay dijumlahkan otomatis ke rasio bobot nilai.' }}
                  </span>
                  <span class="px-2 py-0.5 rounded-lg bg-amber-100 border border-amber-300 font-mono">
                    Total Uraian: {{ totalPointsSummary.essay }} pt
                  </span>
                </div>
              </div>
            </div>

            <!-- Total Soal & Live Effective Breakdown Card -->
            <div class="p-3.5 rounded-2xl bg-white border border-slate-200 space-y-2.5">
              <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs font-bold">
                <div class="flex items-center gap-2 flex-wrap">
                  <span class="px-2.5 py-1 rounded-xl bg-teal-600 text-white font-mono font-black">
                    Total: {{ examForm.total_questions }} Soal
                  </span>
                  <span class="px-2.5 py-1 rounded-xl bg-slate-100 text-slate-700 font-mono font-bold border border-slate-200">
                    Total Poin: {{ totalPointsSummary.total }} pt ({{ totalPointsSummary.obj }} Obj + {{ totalPointsSummary.essay }} Uraian)
                  </span>
                </div>
                <div class="text-slate-600">
                  Rasio Bobot: <strong class="text-teal-700">Objektif {{ examForm.pg_weight }}%</strong> | <strong class="text-amber-700">Uraian {{ examForm.essay_weight }}%</strong>
                </div>
              </div>

              <!-- Live Breakdown Per Question Type -->
              <div class="pt-2 border-t border-slate-100">
                <span class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-1.5">
                  📊 Rincian Kontribusi Tiap Bentuk Soal ke Nilai Akhir (Skala 100%):
                </span>
                <div class="flex flex-wrap gap-1.5">
                  <template v-for="t in effectiveTypeWeights" :key="t.key">
                    <div
                      v-if="t.count > 0"
                      class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border text-[11px] font-semibold bg-slate-50/80 border-slate-200"
                    >
                      <span class="font-bold text-slate-800">{{ t.label }}:</span>
                      <span class="text-slate-500">
                        {{ t.isEssay && useCustomEssayScores ? `${t.count} butir (skor bervariasi) = ${t.totalPoints} pt` : `${t.count} butir × ${t.point} pt = ${t.totalPoints} pt` }}
                      </span>
                      <span class="px-1.5 py-0.5 rounded text-[10px] font-black bg-teal-100 text-teal-800">
                        {{ t.effectivePercent }}% nilai
                      </span>
                    </div>
                  </template>
                </div>
              </div>
            </div>
          </div>

          <!-- Weight Calculation Mode Selector (Auto by Points vs Fixed Ratio) -->
          <div class="p-3.5 rounded-2xl bg-emerald-50/50 border border-emerald-200/80 space-y-2.5">
            <div class="flex items-center justify-between gap-2 flex-wrap">
              <span class="text-xs font-black text-emerald-900 uppercase tracking-wider flex items-center gap-1.5">
                🎯 Mode Perhitungan Bobot Nilai Akhir
              </span>
              <span class="text-[10px] font-bold px-2 py-0.5 rounded-full" :class="weightMode === 'auto' ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-700'">
                {{ weightMode === 'auto' ? 'Mode Akurat Otomatis' : 'Mode Rasio Tetap Manual' }}
              </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
              <button
                type="button"
                @click="setWeightMode('auto')"
                class="p-3 rounded-xl border text-left transition-all cursor-pointer flex items-start gap-2.5"
                :class="weightMode === 'auto'
                  ? 'bg-white border-emerald-500 ring-2 ring-emerald-500/20 shadow-xs'
                  : 'bg-white/60 border-slate-200 hover:bg-white'"
              >
                <div class="w-4 h-4 rounded-full border-2 mt-0.5 flex-shrink-0 flex items-center justify-center" :class="weightMode === 'auto' ? 'border-emerald-600' : 'border-slate-300'">
                  <div v-if="weightMode === 'auto'" class="w-2 h-2 rounded-full bg-emerald-600"></div>
                </div>
                <div>
                  <div class="text-xs font-black text-slate-800">Otomatis Ikuti Poin Butir (Disarankan)</div>
                  <p class="text-[10px] text-slate-500 leading-relaxed mt-0.5">
                    Persentase bobot otomatis disesuaikan dari total poin tiap bentuk soal di atas. Angka bulat, adil, dan bebas selisih desimal.
                  </p>
                </div>
              </button>

              <button
                type="button"
                @click="setWeightMode('manual')"
                class="p-3 rounded-xl border text-left transition-all cursor-pointer flex items-start gap-2.5"
                :class="weightMode === 'manual'
                  ? 'bg-white border-teal-500 ring-2 ring-teal-500/20 shadow-xs'
                  : 'bg-white/60 border-slate-200 hover:bg-white'"
              >
                <div class="w-4 h-4 rounded-full border-2 mt-0.5 flex-shrink-0 flex items-center justify-center" :class="weightMode === 'manual' ? 'border-teal-600' : 'border-slate-300'">
                  <div v-if="weightMode === 'manual'" class="w-2 h-2 rounded-full bg-teal-600"></div>
                </div>
                <div>
                  <div class="text-xs font-black text-slate-800">Rasio Tetap (Objektif % vs Uraian %)</div>
                  <p class="text-[10px] text-slate-500 leading-relaxed mt-0.5">
                    Mengunci porsi nilai akhir (misal wajib 70% : 30%), terlepas dari total poin mentah butir soal.
                  </p>
                </div>
              </button>
            </div>
          </div>

          <!-- KKM & Weights -->
          <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="space-y-1.5">
              <div class="flex items-center justify-between">
                <label class="block text-xs font-black text-slate-700 uppercase tracking-wider">Batas KKM/KKTP *</label>
                <span v-if="detectedKkmInfo" :class="detectedKkmInfo.class" class="px-1.5 py-0.5 rounded text-[9px] font-black uppercase tracking-wider">
                  {{ detectedKkmInfo.label }}
                </span>
              </div>
              <input
                v-model.number="examForm.kkm"
                type="number"
                min="0"
                max="100"
                required
                class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs font-bold text-slate-800 text-center focus:ring-2 focus:ring-teal-400"
              />
              <p class="text-[10px] text-slate-400 font-medium">Otomatis menyesuaikan standar tingkat kelas</p>
            </div>

            <div class="space-y-1.5">
              <div class="flex items-center justify-between">
                <label class="block text-xs font-black text-slate-700 uppercase tracking-wider">
                  Bobot Objektif (%) *
                </label>
                <span v-if="weightMode === 'auto'" class="px-1.5 py-0.5 rounded text-[9px] font-black bg-emerald-100 text-emerald-800 uppercase">
                  Auto Poin
                </span>
              </div>
              <input
                v-model.number="examForm.pg_weight"
                type="number"
                min="0"
                max="100"
                step="any"
                required
                :readonly="weightMode === 'auto'"
                @input="onPgWeightInput"
                :class="weightMode === 'auto'
                  ? 'bg-emerald-50/70 border-emerald-200 text-emerald-800 cursor-not-allowed'
                  : 'bg-slate-50 border-slate-200 text-slate-800 focus:ring-2 focus:ring-teal-400'"
                class="w-full border rounded-xl px-4 py-2.5 text-xs font-bold text-center"
              />
              <p class="text-[10px] text-slate-500 font-medium">
                {{ weightMode === 'auto' ? 'Otomatis: (Poin Objektif ÷ Total Poin) × 100%' : 'Mencakup PG, PGK, B/S, S/TS, Menjodohkan, Isian' }}
              </p>
            </div>

            <div class="space-y-1.5">
              <div class="flex items-center justify-between">
                <label class="block text-xs font-black text-slate-700 uppercase tracking-wider">
                  Bobot Uraian (%) *
                </label>
                <span v-if="weightMode === 'auto'" class="px-1.5 py-0.5 rounded text-[9px] font-black bg-emerald-100 text-emerald-800 uppercase">
                  Auto Poin
                </span>
              </div>
              <input
                v-model.number="examForm.essay_weight"
                type="number"
                min="0"
                max="100"
                step="any"
                readonly
                :class="weightMode === 'auto'
                  ? 'bg-emerald-50/70 border-emerald-200 text-emerald-800'
                  : 'bg-slate-100 border-slate-200 text-slate-500'"
                class="w-full border rounded-xl px-4 py-2.5 text-xs font-bold text-center cursor-not-allowed"
              />
              <p class="text-[10px] text-slate-500 font-medium">Otomatis (100% dikurangi Bobot Objektif)</p>
            </div>
          </div>

          <!-- Quick Presets Bobot Populer Pilihan Bebas Guru -->
          <div class="p-3 bg-slate-50/80 rounded-2xl border border-slate-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider flex items-center gap-1">
              ⚡ Rasio Tetap Cepat (klik untuk ganti ke mode rasio tetap):
            </span>
            <div class="flex items-center gap-1.5 flex-wrap">
              <button
                type="button"
                @click="setBobotPreset(100, 0)"
                class="px-2 py-1 text-[10px] font-bold rounded-lg border cursor-pointer transition-all"
                :class="weightMode === 'manual' && examForm.pg_weight === 100 ? 'bg-teal-600 text-white border-teal-600 shadow-xs' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-100'"
                title="100% Objektif murni tanpa uraian"
              >
                100 : 0
              </button>
              <button
                type="button"
                @click="setBobotPreset(80, 20)"
                class="px-2 py-1 text-[10px] font-bold rounded-lg border cursor-pointer transition-all"
                :class="weightMode === 'manual' && examForm.pg_weight === 80 ? 'bg-teal-600 text-white border-teal-600 shadow-xs' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-100'"
              >
                80 : 20
              </button>
              <button
                type="button"
                @click="setBobotPreset(70, 30)"
                class="px-2 py-1 text-[10px] font-bold rounded-lg border cursor-pointer transition-all"
                :class="weightMode === 'manual' && examForm.pg_weight === 70 ? 'bg-teal-600 text-white border-teal-600 shadow-xs' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-100'"
              >
                70 : 30
              </button>
              <button
                type="button"
                @click="setBobotPreset(60, 40)"
                class="px-2 py-1 text-[10px] font-bold rounded-lg border cursor-pointer transition-all"
                :class="weightMode === 'manual' && examForm.pg_weight === 60 ? 'bg-teal-600 text-white border-teal-600 shadow-xs' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-100'"
              >
                60 : 40
              </button>
              <button
                type="button"
                @click="setBobotPreset(50, 50)"
                class="px-2 py-1 text-[10px] font-bold rounded-lg border cursor-pointer transition-all"
                :class="weightMode === 'manual' && examForm.pg_weight === 50 ? 'bg-teal-600 text-white border-teal-600 shadow-xs' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-100'"
              >
                50 : 50
              </button>
              <button
                type="button"
                @click="setBobotPreset(40, 60)"
                class="px-2 py-1 text-[10px] font-bold rounded-lg border cursor-pointer transition-all"
                :class="weightMode === 'manual' && examForm.pg_weight === 40 ? 'bg-teal-600 text-white border-teal-600 shadow-xs' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-100'"
              >
                40 : 60
              </button>
            </div>
          </div>

          <!-- Quick Keys String (Optional - Hanya Saat Buat Paket Baru) -->
          <div v-if="!isEditingExam" class="space-y-1.5">
            <label class="block text-xs font-black text-slate-700 uppercase tracking-wider">Kunci Jawaban Cepat (Opsional)</label>
            <input
              v-model="examForm.quick_keys"
              type="text"
              placeholder="Contoh: ABCDABCDABCD... (bisa diisi nanti)"
              class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-xs font-mono font-bold text-slate-800 uppercase focus:ring-2 focus:ring-teal-400"
            />
          </div>

          <!-- Modal Action -->
          <div class="pt-4 border-t border-slate-100 flex justify-end gap-3">
            <button
              type="button"
              @click="showCreateModal = false"
              class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs transition-colors cursor-pointer"
            >
              Batal
            </button>
            <button
              type="submit"
              :disabled="creatingExam"
              class="px-6 py-2.5 bg-teal-600 hover:bg-teal-700 text-white font-bold rounded-xl text-xs transition-all shadow-md shadow-teal-600/20 cursor-pointer disabled:opacity-50"
            >
              {{ creatingExam ? (isEditingExam ? 'Menyimpan...' : 'Membuat...') : (isEditingExam ? 'Simpan Perubahan' : 'Buat Paket Ujian') }}
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- STUDENT ANSWER DETAIL MODAL -->
    <div v-if="showStudentModal && selectedStudent" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 sm:p-6">
      <div class="bg-white rounded-[2.5rem] shadow-2xl w-full max-w-4xl overflow-hidden border border-slate-100 flex flex-col max-h-[90vh]">
        <!-- Modal Header -->
        <div class="px-4 sm:px-8 py-4 sm:py-5 border-b border-slate-100 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 bg-slate-50/70 flex-shrink-0">
          <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-2xl bg-teal-600 text-white flex items-center justify-center font-black text-sm shadow-md shadow-teal-600/20 font-lexend flex-shrink-0">
              {{ selectedStudentIndex + 1 }}
            </div>
            <div>
              <div class="flex items-center gap-1.5 sm:gap-2 flex-wrap">
                <h2 class="text-sm sm:text-base font-black text-slate-800 font-lexend">{{ selectedStudent.name }}</h2>
                <span v-if="isMultiRombelExam && selectedStudent.origin_class_name && selectedStudent.origin_class_name !== '-'" class="px-2 py-0.5 rounded text-[10px] font-extrabold bg-teal-50 text-teal-700 border border-teal-200">
                  Rombel: {{ selectedStudent.origin_class_name }}
                </span>
                <span class="text-[10px] sm:text-xs font-mono font-bold px-2 py-0.5 rounded bg-slate-200 text-slate-700">NISN: {{ selectedStudent.nisn || '-' }}</span>
                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full" :class="selectedStudent.gender === 'L' ? 'bg-blue-50 text-blue-700' : 'bg-pink-50 text-pink-700'">
                  {{ selectedStudent.gender === 'L' ? 'Laki-laki' : 'Perempuan' }}
                </span>
              </div>
              <p class="text-[11px] sm:text-xs text-slate-400 font-medium mt-0.5">
                Siswa ke-{{ selectedStudentIndex + 1 }} dari {{ displayedGradingStudents.length }} siswa • {{ printClassDisplay }}
                <span v-if="isMultiRombelExam && selectedStudent.origin_class_name && selectedStudent.origin_class_name !== '-'" class="text-teal-600 font-bold"> (Asal: {{ selectedStudent.origin_class_name }})</span>
              </p>
            </div>
          </div>

          <div class="flex items-center gap-1.5 sm:gap-2 w-full sm:w-auto justify-between sm:justify-end">
            <button
              type="button"
              @click="prevStudent"
              :disabled="selectedStudentIndex <= 0"
              class="px-2.5 sm:px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 active:scale-95 text-slate-700 text-xs font-bold transition-all disabled:opacity-30 cursor-pointer flex items-center gap-1 shadow-2xs"
            >
              <ChevronLeft class="w-4 h-4" />
              <span>Sebelumnya</span>
            </button>

            <button
              type="button"
              @click="nextStudent"
              :disabled="selectedStudentIndex >= displayedGradingStudents.length - 1"
              class="px-2.5 sm:px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 active:scale-95 text-slate-700 text-xs font-bold transition-all disabled:opacity-30 cursor-pointer flex items-center gap-1 shadow-2xs"
            >
              <span>Berikutnya</span>
              <ChevronRight class="w-4 h-4" />
            </button>

            <button
              @click="closeStudentModal"
              class="w-8 h-8 sm:w-9 sm:h-9 flex items-center justify-center rounded-full bg-white text-slate-400 hover:text-slate-800 hover:bg-slate-100 transition-colors border border-slate-100 shadow-sm cursor-pointer ml-1 sm:ml-2"
            >
              <X class="w-4 h-4" />
            </button>
          </div>
        </div>

        <!-- Modal Content: Scrollable Grid of Questions -->
        <div class="p-6 overflow-y-auto space-y-4 flex-1">
          <!-- Progres Pengisian Butir Soal Siswa -->
          <div class="p-3.5 rounded-2xl border transition-all duration-300" :class="selectedStudentQuestionProgress.isComplete ? 'bg-emerald-50/70 border-emerald-200' : 'bg-slate-50 border-slate-200'">
            <div class="flex items-center justify-between gap-2 text-xs mb-2">
              <div class="flex items-center gap-2 font-bold" :class="selectedStudentQuestionProgress.isComplete ? 'text-emerald-800' : 'text-slate-700'">
                <span>Progres Pengisian Soal:</span>
                <span class="px-2 py-0.5 rounded-lg text-[11px] font-black" :class="selectedStudentQuestionProgress.isComplete ? 'bg-emerald-600 text-white' : 'bg-white text-slate-800 border border-slate-200'">
                  {{ selectedStudentQuestionProgress.answered }} / {{ selectedStudentQuestionProgress.total }} Butir ({{ selectedStudentQuestionProgress.percent }}%)
                </span>
              </div>
              <span
                v-if="selectedStudentQuestionProgress.isComplete"
                class="inline-flex items-center gap-1 text-[11px] font-extrabold text-emerald-700 animate-pop-in"
              >
                <Check class="w-3.5 h-3.5" />
                Semua butir terisi!
              </span>
              <span v-else class="text-[11px] font-bold text-rose-600">
                Masih ada {{ selectedStudentQuestionProgress.remaining }} butir belum diisi
              </span>
            </div>
            <div class="w-full h-2 bg-slate-200/80 rounded-full overflow-hidden">
              <div
                class="h-full rounded-full transition-all duration-300 ease-out"
                :class="selectedStudentQuestionProgress.isComplete ? 'bg-gradient-to-r from-emerald-500 to-teal-500' : (selectedStudentQuestionProgress.answered > 0 ? 'bg-gradient-to-r from-amber-400 to-teal-500' : 'bg-rose-400')"
                :style="{ width: selectedStudentQuestionProgress.percent + '%' }"
              ></div>
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3">
            <div
              v-for="q in activeQuestions"
              :key="q.id || q.question_number"
              class="p-3.5 rounded-2xl border transition-all duration-300 space-y-2"
              :class="isQuestionAnsweredForStudent(selectedStudent, q)
                ? 'bg-emerald-50/55 border-emerald-300 shadow-2xs ring-1 ring-emerald-200/60'
                : 'bg-rose-50/30 border-rose-200/90 hover:border-rose-300'"
            >
              <div class="flex items-center justify-between gap-1.5">
                <div class="flex items-center gap-1.5">
                  <span class="text-xs font-black font-lexend text-slate-800">No. {{ q.question_number }}</span>
                  <span
                    v-if="isQuestionAnsweredForStudent(selectedStudent, q)"
                    class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded-full bg-emerald-100 text-emerald-700 text-[9px] font-extrabold animate-pop-in"
                    title="Sudah diisi"
                  >
                    <Check class="w-2.5 h-2.5" />
                    <span>Terisi</span>
                  </span>
                  <span
                    v-else
                    class="px-1.5 py-0.5 rounded-full bg-rose-100/80 text-rose-600 text-[9px] font-bold"
                    title="Belum diisi"
                  >
                    Belum
                  </span>
                </div>
                <span class="text-[9px] px-2 py-0.5 rounded-full font-extrabold uppercase border bg-white text-slate-600">
                  {{ questionTypeLabel(q.question_type) }}
                </span>
              </div>

              <!-- Question Correct Answer Display for Teacher Reference -->
              <div class="text-[10px] text-slate-500 font-medium">
                Kunci: <strong class="text-teal-700 font-mono">{{ q.correct_answer || (['essay', 'short_answer'].includes(q.question_type) ? `Maks ${q.score_weight || (q.question_type === 'essay' ? 10 : 2)}` : '-') }}</strong>
              </div>

              <!-- Input Controls for Student's Answer -->
              <!-- 1. PG Biasa -->
              <div v-if="q.question_type === 'pg'" class="grid grid-cols-4 gap-1">
                <button
                  v-for="opt in ['A', 'B', 'C', 'D']"
                  :key="opt"
                  type="button"
                  @click="setStudentAnswer(selectedStudent, q.question_number, opt)"
                  :class="getStudentAnswer(selectedStudent, q.question_number) === opt ? 'bg-teal-600 text-white shadow-sm font-black' : 'bg-white text-slate-600 hover:bg-slate-100 font-bold border border-slate-200'"
                  class="h-7 text-xs rounded-lg transition-all cursor-pointer"
                >
                  {{ opt }}
                </button>
              </div>

              <!-- 2. PG Kompleks -->
              <div v-else-if="q.question_type === 'pg_complex'" class="space-y-1">
                <div class="grid grid-cols-4 gap-1">
                  <button
                    v-for="opt in ['A', 'B', 'C', 'D']"
                    :key="opt"
                    type="button"
                    @click="toggleStudentComplexOption(selectedStudent, q.question_number, opt)"
                    :class="isStudentComplexSelected(selectedStudent, q.question_number, opt) ? 'bg-purple-600 text-white shadow-sm font-black' : 'bg-white text-slate-600 hover:bg-slate-100 font-bold border border-slate-200'"
                    class="h-7 text-xs rounded-lg transition-all cursor-pointer"
                  >
                    {{ opt }}
                  </button>
                </div>
                <div class="text-[9px] font-mono font-bold text-purple-700 truncate">
                  Jwb: {{ getStudentAnswer(selectedStudent, q.question_number) || '-' }}
                </div>
              </div>

              <!-- 3. Benar / Salah -->
              <div v-else-if="q.question_type === 'true_false'" class="grid grid-cols-2 gap-1">
                <button
                  type="button"
                  @click="setStudentAnswer(selectedStudent, q.question_number, 'B')"
                  :class="getStudentAnswer(selectedStudent, q.question_number) === 'B' ? 'bg-sky-600 text-white shadow-sm font-black' : 'bg-white text-slate-600 hover:bg-slate-100 font-bold border border-slate-200'"
                  class="h-7 text-[10px] rounded-lg transition-all cursor-pointer"
                >
                  Benar (B)
                </button>
                <button
                  type="button"
                  @click="setStudentAnswer(selectedStudent, q.question_number, 'S')"
                  :class="getStudentAnswer(selectedStudent, q.question_number) === 'S' ? 'bg-sky-600 text-white shadow-sm font-black' : 'bg-white text-slate-600 hover:bg-slate-100 font-bold border border-slate-200'"
                  class="h-7 text-[10px] rounded-lg transition-all cursor-pointer"
                >
                  Salah (S)
                </button>
              </div>

              <!-- 4. Setuju / Tidak Setuju -->
              <div v-else-if="q.question_type === 'agree_disagree'" class="grid grid-cols-2 gap-1">
                <button
                  type="button"
                  @click="setStudentAnswer(selectedStudent, q.question_number, 'S')"
                  :class="getStudentAnswer(selectedStudent, q.question_number) === 'S' ? 'bg-indigo-600 text-white shadow-sm font-black' : 'bg-white text-slate-600 hover:bg-slate-100 font-bold border border-slate-200'"
                  class="h-7 text-[10px] rounded-lg transition-all cursor-pointer"
                >
                  Setuju (S)
                </button>
                <button
                  type="button"
                  @click="setStudentAnswer(selectedStudent, q.question_number, 'TS')"
                  :class="getStudentAnswer(selectedStudent, q.question_number) === 'TS' ? 'bg-indigo-600 text-white shadow-sm font-black' : 'bg-white text-slate-600 hover:bg-slate-100 font-bold border border-slate-200'"
                  class="h-7 text-[10px] rounded-lg transition-all cursor-pointer"
                >
                  Tidak (TS)
                </button>
              </div>

              <!-- 5. Menjodohkan -->
              <div v-else-if="q.question_type === 'matching'" class="space-y-1.5">
                <div class="flex items-center justify-between text-[10px] font-bold text-emerald-800">
                  <span>Nilai Skor:</span>
                  <span>Maks: {{ q.score_weight || 4 }}</span>
                </div>
                <input
                  v-model.number="selectedStudent.essay_scores[String(q.question_number)]"
                  type="number"
                  min="0"
                  :max="q.score_weight || 4"
                  step="any"
                  :placeholder="`0-${q.score_weight || 4}`"
                  class="w-full bg-white border border-emerald-300 rounded-lg px-2 py-1 text-center text-xs font-bold text-emerald-900 focus:ring-1 focus:ring-emerald-400"
                />
                <div>
                  <div class="text-[8px] font-bold text-slate-500 uppercase flex items-center justify-between mb-0.5">
                    <span>Jawaban Siswa:</span>
                    <span v-if="q.correct_answer" class="text-emerald-700 font-mono font-normal">Kunci: {{ q.correct_answer }}</span>
                  </div>
                  <input
                    :value="getStudentAnswer(selectedStudent, q.question_number)"
                    @input="e => setStudentAnswer(selectedStudent, q.question_number, e.target.value.toUpperCase())"
                    type="text"
                    placeholder="1A,2C,3B"
                    class="w-full bg-slate-50 border border-slate-200 rounded-lg px-2 py-1 text-center text-xs font-mono font-bold text-slate-800 uppercase focus:ring-1 focus:ring-emerald-400"
                  />
                </div>
              </div>

              <!-- 6. Isian Singkat -->
              <div v-else-if="q.question_type === 'short_answer'" class="space-y-1">
                <div class="flex items-center justify-between text-[10px] font-bold text-blue-800">
                  <span>Nilai:</span>
                  <span>Maks: {{ q.score_weight || 2 }}</span>
                </div>
                <input
                  v-model.number="selectedStudent.essay_scores[String(q.question_number)]"
                  type="number"
                  min="0"
                  :max="q.score_weight || 2"
                  step="any"
                  :placeholder="`0-${q.score_weight || 2}`"
                  class="w-full bg-white border border-blue-300 rounded-lg px-2 py-1 text-center text-xs font-bold text-blue-900 focus:ring-1 focus:ring-blue-400"
                />
              </div>

              <!-- 7. Uraian -->
              <div v-else-if="q.question_type === 'essay'" class="space-y-1">
                <div class="flex items-center justify-between text-[10px] font-bold text-amber-800">
                  <span>Nilai:</span>
                  <span>Maks: {{ q.score_weight || 10 }}</span>
                </div>
                <input
                  v-model.number="selectedStudent.essay_scores[String(q.question_number)]"
                  type="number"
                  min="0"
                  :max="q.score_weight || 10"
                  step="any"
                  :placeholder="`0-${q.score_weight || 10}`"
                  class="w-full bg-white border border-amber-300 rounded-lg px-2 py-1 text-center text-xs font-bold text-amber-900 focus:ring-1 focus:ring-amber-400"
                />
              </div>
            </div>
          </div>
        </div>

        <!-- Modal Footer -->
        <div class="px-4 sm:px-8 py-3.5 sm:py-4 border-t border-slate-100 flex flex-col gap-3 bg-slate-50/80 flex-shrink-0">
          <!-- Baris 1: Status Sinkronisasi & Opsi Bantuan Cepat -->
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
            <div class="flex items-center gap-2">
              <span
                v-if="isCurrentStudentDirty"
                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-amber-50 border border-amber-300 text-amber-900 text-[11px] font-bold"
              >
                <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                Ada perubahan belum disimpan ke database
              </span>
              <span
                v-else
                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-200/70 text-slate-600 text-[11px] font-medium"
              >
                <Check class="w-3.5 h-3.5 text-emerald-600" />
                Data siswa ini tersimpan aman
              </span>
            </div>

            <!-- Bantuan Cepat (Pas KKM, Salin Kunci, Reset) -->
            <div class="grid grid-cols-3 sm:flex sm:items-center gap-1.5 w-full sm:w-auto">
              <button
                type="button"
                @click="fillStudentWithKKM(selectedStudent)"
                class="px-2.5 sm:px-3 py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 font-bold rounded-xl text-[11px] sm:text-xs transition-all flex items-center justify-center gap-1 cursor-pointer shadow-2xs active:scale-95"
                :title="`Isi jawaban siswa ini otomatis pas dengan batas KKM (${activeExam?.kkm || 75})`"
              >
                <Target class="w-3.5 h-3.5 text-amber-600" />
                <span class="truncate">Pas KKM ({{ activeExam?.kkm || 75 }})</span>
              </button>
              <button
                type="button"
                @click="fillStudentWithAnswerKeys(selectedStudent)"
                class="px-2.5 sm:px-3 py-1.5 bg-teal-50 hover:bg-teal-100 text-teal-800 border border-teal-200 font-bold rounded-xl text-[11px] sm:text-xs transition-all flex items-center justify-center gap-1 cursor-pointer shadow-2xs active:scale-95"
                title="Salin 100% kunci jawaban lengkap ke siswa ini"
              >
                <Sparkles class="w-3.5 h-3.5 text-teal-600" />
                <span class="truncate">Salin Kunci</span>
              </button>
              <button
                type="button"
                @click="resetStudentCorrection(selectedStudent)"
                class="px-2.5 sm:px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-bold rounded-xl text-[11px] sm:text-xs transition-all flex items-center justify-center gap-1 cursor-pointer shadow-2xs active:scale-95"
                title="Kosongkan seluruh koreksi dan nilai siswa ini"
              >
                <RotateCcw class="w-3.5 h-3.5 text-rose-600" />
                <span>Reset</span>
              </button>
            </div>
          </div>

          <!-- Baris 2: Aksi Simpan Utama & Navigasi (Mudah Dijangkau Jempol di HP) -->
          <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-200/70">
            <button
              type="button"
              @click="closeStudentModal"
              class="px-4 py-2 sm:py-2.5 bg-white hover:bg-slate-100 active:scale-95 text-slate-700 border border-slate-200 font-bold rounded-xl text-xs transition-colors cursor-pointer shadow-2xs flex-shrink-0"
            >
              Tutup
            </button>

            <div class="flex items-center gap-2 flex-wrap sm:flex-nowrap justify-end w-full sm:w-auto">
              <button
                type="button"
                @click="saveCurrentStudentCorrection(false)"
                :disabled="savingSingleStudent"
                class="px-4 sm:px-5 py-2 sm:py-2.5 bg-teal-600 hover:bg-teal-700 active:scale-95 text-white font-black rounded-xl text-xs transition-all flex items-center justify-center gap-1.5 cursor-pointer shadow-md shadow-teal-600/25 disabled:opacity-50 flex-1 sm:flex-initial"
              >
                <Zap class="w-4 h-4 fill-white" />
                <span>{{ savingSingleStudent ? 'Menyimpan...' : 'Simpan Nilai' }}</span>
              </button>

              <button
                type="button"
                @click="saveCurrentStudentCorrection(true)"
                :disabled="savingSingleStudent"
                class="px-4 sm:px-5 py-2 sm:py-2.5 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 active:scale-95 text-white font-black rounded-xl text-xs transition-all flex items-center justify-center gap-1.5 cursor-pointer shadow-md shadow-emerald-600/25 disabled:opacity-50 flex-1 sm:flex-initial"
                title="Simpan nilai siswa ini dan langsung buka form siswa berikutnya"
              >
                <span>Simpan &amp; Lanjut</span>
                <ChevronRight class="w-4 h-4" />
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- PRINT PREVIEW MODAL: REKAPITULASI NILAI CAPAIAN PER BENTUK SOAL (KONSEP 1) -->
    <div v-if="showPrintModal && activeExam" class="fixed inset-0 bg-slate-900/80 backdrop-blur-sm z-[70] flex flex-col p-2 sm:p-6 overflow-hidden">
      <div class="bg-white rounded-3xl shadow-2xl w-full max-w-7xl mx-auto flex flex-col h-full max-h-full overflow-hidden border border-slate-200">
        <!-- Modal Toolbar Header (Pinned at Top, never overlaps content) -->
        <div class="no-print px-5 sm:px-8 py-3.5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50 flex-shrink-0 z-20">
          <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-2xl bg-emerald-600 text-white flex items-center justify-center shadow-md shadow-emerald-600/20 flex-shrink-0">
              <Printer class="w-5 h-5" />
            </div>
            <div>
              <div class="flex items-center gap-2 flex-wrap">
                <h3 class="text-sm font-black text-slate-800 font-lexend uppercase tracking-wider">Pratinjau Lembar Rekap Capaian per Bentuk Soal</h3>
                <span
                  :class="selectedPaperSize === 'f4' ? 'bg-teal-100 text-teal-800 border-teal-300' : 'bg-emerald-100 text-emerald-800 border-emerald-300'"
                  class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border flex items-center gap-1"
                >
                  <span class="w-1.5 h-1.5 rounded-full" :class="selectedPaperSize === 'f4' ? 'bg-teal-600' : 'bg-emerald-600'"></span>
                  {{ selectedPaperSize === 'f4' ? 'Ukuran F4 / Folio (33 × 21.5 cm)' : 'Ukuran A4 (29.7 × 21 cm)' }}
                </span>
              </div>
              <p class="text-xs text-slate-500 font-medium">Format resmi madrasah. Tampilan di bawah ini adalah representasi nyata lembar cetak.</p>
            </div>
          </div>

          <div class="flex items-center gap-2 flex-wrap justify-end">
            <!-- Rombel Filter inside Print Recap Modal -->
            <div v-if="studentRombelTabs.length > 2" class="flex items-center bg-slate-200/90 p-1 rounded-xl border border-slate-300 shadow-inner">
              <button
                v-for="rtab in studentRombelTabs"
                :key="'print-rombel-' + rtab.key"
                type="button"
                @click="selectedStudentRombel = rtab.key"
                :class="selectedStudentRombel === rtab.key ? 'bg-white text-teal-800 shadow font-black' : 'text-slate-600 hover:text-slate-900 font-semibold'"
                class="px-2.5 py-1.5 rounded-lg text-xs transition-all cursor-pointer"
              >
                {{ rtab.key === 'all' ? 'Semua' : rtab.key }}
              </button>
            </div>

            <!-- Pilihan Ukuran Kertas (A4 / F4) -->
            <div class="flex items-center bg-slate-200/90 p-1 rounded-xl border border-slate-300 shadow-inner">
              <button
                type="button"
                @click="selectedPaperSize = 'f4'"
                :class="selectedPaperSize === 'f4' ? 'bg-white text-emerald-800 shadow font-black' : 'text-slate-600 hover:text-slate-900 font-semibold'"
                class="px-3 py-1.5 rounded-lg text-xs transition-all flex items-center gap-1.5 cursor-pointer"
                title="Kertas F4 / Folio Lanskap (330 x 215 mm) - Standar madrasah, ruang tabel lebih lega & tidak terpotong"
              >
                <span>F4 / Folio</span>
                <span class="px-1.5 py-0.2 bg-emerald-100 text-emerald-800 text-[9px] font-black rounded-full uppercase tracking-tighter">Rekomendasi</span>
              </button>
              <button
                type="button"
                @click="selectedPaperSize = 'a4'"
                :class="selectedPaperSize === 'a4' ? 'bg-white text-slate-900 shadow font-black' : 'text-slate-600 hover:text-slate-900 font-semibold'"
                class="px-3 py-1.5 rounded-lg text-xs transition-all flex items-center gap-1.5 cursor-pointer"
                title="Kertas A4 Lanskap (297 x 210 mm)"
              >
                <span>A4</span>
              </button>
            </div>

            <button
              @click="printDocument"
              type="button"
              class="px-4 sm:px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 active:scale-95 text-white font-bold rounded-xl text-xs transition-all shadow-md shadow-emerald-600/20 flex items-center gap-2 cursor-pointer"
            >
              <Printer class="w-4 h-4" />
              <span>Cetak / Simpan PDF</span>
            </button>

            <button
              @click="exportToWord"
              type="button"
              class="px-4 sm:px-5 py-2.5 bg-blue-600 hover:bg-blue-700 active:scale-95 text-white font-bold rounded-xl text-xs transition-all shadow-md shadow-blue-600/20 flex items-center gap-2 cursor-pointer"
              title="Unduh format dokumen Microsoft Word (.doc) dengan tata letak lanskap resmi"
            >
              <FileText class="w-4 h-4" />
              <span>Unduh Word (.doc)</span>
            </button>

            <button
              @click="showPrintModal = false"
              type="button"
              class="px-4 py-2.5 bg-slate-200 hover:bg-slate-300 active:scale-95 text-slate-700 font-bold rounded-xl text-xs transition-colors cursor-pointer"
            >
              Tutup
            </button>
          </div>
        </div>

        <!-- Canvas Area (Smooth scroll, content always starts at top y=0, perfectly centered) -->
        <div class="flex-1 overflow-auto bg-slate-200/90 p-4 sm:p-8 flex justify-start xl:justify-center items-start">
          <!-- The Printable Sheet Container -->
          <div
            id="printableRecapSheet"
            :class="selectedPaperSize === 'f4' ? 'w-[1240px] min-w-[1240px]' : 'w-[1080px] min-w-[1080px]'"
            class="printable-recap-sheet bg-white p-8 sm:p-10 shadow-2xl border border-slate-300 text-slate-900 rounded-xl space-y-5 my-2 transition-all duration-200"
          >
            
            <!-- 1. KOP RESMI MADRASAH DENGAN LOGO RESMI -->
            <div class="flex items-center gap-5 border-b-4 border-double border-slate-900 pb-3">
              <div class="w-20 h-20 flex-shrink-0 flex items-center justify-center">
                <img
                  v-if="schoolProfile?.app_logo_url || schoolProfile?.app_logo"
                  :src="schoolProfile?.app_logo_url || getImageUrl(schoolProfile?.app_logo)"
                  class="w-full h-full object-contain"
                  alt="Logo Madrasah"
                />
                <div v-else class="w-18 h-18 rounded-2xl bg-teal-800 text-white flex items-center justify-center font-black text-xl shadow-md">
                  MTS
                </div>
              </div>
              <div class="text-center flex-1 pr-6 sm:pr-14">
                <div class="text-xs sm:text-sm font-bold tracking-widest text-slate-700 uppercase">
                  {{ schoolProfile?.school_foundation || 'YAYASAN PENDIDIKAN ISLAM AL-HASANAH' }}
                </div>
                <h1 class="text-xl sm:text-2xl font-black font-lexend uppercase tracking-wide text-slate-900 mt-0.5">
                  {{ schoolProfile?.school_name || 'MADRASAH TSANAWIYAH AL - HASANAH' }}
                </h1>
                <div class="text-[11px] sm:text-xs font-semibold text-slate-600 mt-0.5">
                  {{ cleanKopTagline(schoolProfile?.school_tagline) }} • Status: {{ schoolProfile?.school_accreditation || 'TERAKREDITASI A' }}
                </div>
                <div class="text-[10px] sm:text-[11px] text-slate-600 mt-0.5">
                  {{ schoolProfile?.school_address || 'Jl. Ciapus Sukamakmur No.05, Ciomas, Bogor' }}
                </div>
                <div class="text-[10px] text-slate-500 font-mono mt-0.5">
                  Telp: {{ schoolProfile?.school_phone || '081617666017' }} • Email: {{ schoolProfile?.school_email || 'mtsalhasanah.ciomas@gmail.com' }}
                </div>
              </div>
            </div>

            <!-- 2. JUDUL LEMBAR REKAPITULASI -->
            <div class="text-center space-y-1">
              <h2 class="text-sm sm:text-base font-black uppercase tracking-wider text-slate-900 font-lexend underline decoration-slate-900 underline-offset-4">
                LEMBAR REKAPITULASI CAPAIAN NILAI ASESMEN PER BENTUK SOAL
              </h2>
              <p class="text-xs font-bold text-slate-700 uppercase tracking-wide">
                {{ getExamTypeFullName(activeExam.exam_type) }} • SEMESTER {{ formatSemester(activeExam.semester || activeExam.academic_year?.semester) }} • TAHUN PELAJARAN {{ formatAcademicYear(activeExam) }}
              </p>
            </div>

            <!-- 3. METADATA ASESMEN -->
            <div class="grid grid-cols-2 gap-x-8 gap-y-1.5 text-xs font-medium border border-slate-300 rounded-lg p-3 bg-slate-50/70">
              <div class="space-y-1">
                <div class="flex"><span class="w-32 font-bold text-slate-700">Mata Pelajaran</span><span class="mr-2">:</span><strong class="text-slate-900">{{ activeExam.subject?.name || '-' }}</strong></div>
                <div class="flex"><span class="w-32 font-bold text-slate-700">Kelas / Rombel</span><span class="mr-2">:</span><strong class="text-slate-900">{{ printClassDisplay }}</strong></div>
                <div class="flex"><span class="w-32 font-bold text-slate-700">Guru Pengampu</span><span class="mr-2">:</span><span>{{ activeExam.teacher?.full_name || activeExam.teacher?.name || '-' }}</span></div>
                <div class="flex"><span class="w-32 font-bold text-slate-700">Nama Paket Ujian</span><span class="mr-2">:</span><span>{{ activeExam.title }}</span></div>
              </div>
              <div class="space-y-1">
                <div class="flex"><span class="w-36 font-bold text-slate-700">Jenis Asesmen</span><span class="mr-2">:</span><strong class="text-slate-900">{{ getExamTypeFullName(activeExam.exam_type) }}</strong></div>
                <div class="flex"><span class="w-36 font-bold text-slate-700">KKM / KKTP</span><span class="mr-2">:</span><strong class="text-teal-900 bg-teal-100/70 px-2 py-0.5 rounded border border-teal-300">{{ activeExam.kkm }}</strong></div>
                <div class="flex"><span class="w-36 font-bold text-slate-700">Bobot Penilaian</span><span class="mr-2">:</span><span>Objektif: {{ activeExam.pg_weight }}% | Uraian: {{ activeExam.essay_weight }}%</span></div>
                <div class="flex"><span class="w-36 font-bold text-slate-700">Komposisi Soal</span><span class="mr-2">:</span><span class="font-semibold">{{ activeExam.total_questions }} Butir ({{ activeQuestionTypesList.map(t => `${t.count} ${t.label}`).join(', ') }})</span></div>
              </div>
            </div>

            <!-- 4. TABEL CAPAIAN PER BENTUK SOAL -->
            <div class="overflow-x-auto">
              <table class="w-full text-left text-[11px] border-collapse border border-slate-300 bg-white">
                <thead>
                  <tr class="bg-slate-100 text-slate-800 uppercase font-black tracking-wider text-center text-[10px]">
                    <th rowspan="2" class="border border-slate-300 px-2 py-2 w-10">No</th>
                    <th rowspan="2" class="border border-slate-300 px-2.5 py-2 w-28">NISN</th>
                    <th rowspan="2" class="border border-slate-300 px-3 py-2 text-left min-w-[180px]">Nama Siswa</th>
                    <th rowspan="2" class="border border-slate-300 px-1.5 py-2 w-10">L/P</th>
                    <!-- Dynamic Columns for each Active Question Type -->
                    <th :colspan="activeQuestionTypesList.length" class="border border-slate-300 px-3 py-1.5 bg-slate-200/80 text-teal-950 font-black">
                      Capaian Nilai per Bentuk Soal (Poin / Maks)
                    </th>
                    <th rowspan="2" class="border border-slate-300 px-2 py-2 w-18">Nilai Asli</th>
                    <th rowspan="2" class="border border-slate-300 px-2 py-2 w-18">Nilai Rem.</th>
                    <th rowspan="2" class="border border-slate-300 px-2 py-2 w-18 bg-slate-150 font-black">Nilai Akhir</th>
                    <th rowspan="2" class="border border-slate-300 px-2 py-2 w-24">Keterangan</th>
                  </tr>
                  <tr class="bg-slate-50 text-slate-700 font-bold text-center text-[10px]">
                    <th
                      v-for="typeObj in activeQuestionTypesList"
                      :key="typeObj.key"
                      class="border border-slate-300 px-2 py-1.5 min-w-[80px]"
                    >
                      <div class="font-bold text-slate-800">{{ typeObj.label }}</div>
                      <div class="text-[9px] text-slate-500 font-normal">({{ typeObj.count }} Soal • Maks {{ typeObj.maxScore }})</div>
                    </th>
                  </tr>
                </thead>
                <tbody>
                  <tr
                    v-for="(student, idx) in filteredActiveStudents"
                    :key="student.id"
                    class="hover:bg-slate-50/50"
                  >
                    <td class="border border-slate-300 px-2 py-1.5 text-center font-bold text-slate-500">{{ idx + 1 }}</td>
                    <td class="border border-slate-300 px-2.5 py-1.5 text-center font-mono text-slate-600">{{ student.nisn || '-' }}</td>
                    <td class="border border-slate-300 px-3 py-1.5 font-bold text-slate-800">
                      {{ student.name }}
                      <span v-if="isMultiRombelExam && selectedStudentRombel === 'all' && student.origin_class_name && student.origin_class_name !== '-'" class="ml-1 text-[10px] text-teal-700 font-bold">({{ student.origin_class_name }})</span>
                    </td>
                    <td class="border border-slate-300 px-1.5 py-1.5 text-center font-bold text-slate-600">{{ student.gender || '-' }}</td>

                    <!-- Scores per question type -->
                    <td
                      v-for="typeObj in activeQuestionTypesList"
                      :key="typeObj.key"
                      class="border border-slate-300 px-2 py-1.5 text-center"
                    >
                      <div class="font-bold text-slate-800">
                        {{ calculateStudentTypeScore(student, typeObj).earned }}
                      </div>
                      <div class="text-[9px] text-slate-500">
                        ({{ calculateStudentTypeScore(student, typeObj).percentage }}%)
                      </div>
                    </td>

                    <!-- Initial Exam Score -->
                    <td class="border border-slate-300 px-2 py-1.5 text-center font-bold" :class="(student.total_score !== null && student.total_score < activeExam.kkm) ? 'text-rose-600' : 'text-slate-800'">
                      {{ student.total_score !== null ? student.total_score : '-' }}
                    </td>

                    <!-- Remedial Score -->
                    <td class="border border-slate-300 px-2 py-1.5 text-center font-bold text-teal-700">
                      {{ (student.remedial_score !== null && student.remedial_score !== undefined && student.remedial_score !== '') ? student.remedial_score : '-' }}
                    </td>

                    <!-- Final Grade -->
                    <td class="border border-slate-300 px-2 py-1.5 text-center font-black text-slate-900 bg-slate-50/70">
                      {{ getStudentFinalGrade(student) }}
                    </td>

                    <!-- Status -->
                    <td class="border border-slate-300 px-2 py-1.5 text-center font-black text-[10px]">
                      <span
                        v-if="getStudentPrintStatus(student) === 'TUNTAS'"
                        class="text-emerald-700"
                      >
                        TUNTAS
                      </span>
                      <span
                        v-else-if="getStudentPrintStatus(student) === 'TUNTAS (REM)'"
                        class="text-teal-700"
                      >
                        TUNTAS (REM)
                      </span>
                      <span
                        v-else-if="getStudentPrintStatus(student) === 'REMEDIAL'"
                        class="text-rose-600"
                      >
                        REMEDIAL
                      </span>
                      <span
                        v-else
                        class="text-slate-400"
                      >
                        BELUM UJIAN
                      </span>
                    </td>
                  </tr>

                  <tr v-if="filteredActiveStudents.length === 0">
                    <td :colspan="8 + activeQuestionTypesList.length" class="border border-slate-300 px-4 py-6 text-center text-slate-400">
                      Tidak ada data siswa pada kelas ini.
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>

            <!-- 5. STATISTIK KETUNTASAN KLASIKAL -->
            <div class="space-y-1.5">
              <div class="text-xs font-black text-slate-800 uppercase tracking-wider">Rekapitulasi Ketuntasan Klasikal:</div>
              <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs">
                <div class="p-2 border border-slate-300 rounded bg-slate-50">
                  <span class="text-slate-500 block text-[10px]">Total Siswa Peserta</span>
                  <strong class="text-slate-800 text-sm">{{ printStats.participated }} / {{ printStats.total }} Siswa</strong>
                </div>
                <div class="p-2 border border-slate-300 rounded bg-slate-50">
                  <span class="text-slate-500 block text-[10px]">Tuntas (Murni + Rem)</span>
                  <strong class="text-emerald-700 text-sm">{{ printStats.totalPassed }} Siswa ({{ printStats.passPercentage }}%)</strong>
                </div>
                <div class="p-2 border border-slate-300 rounded bg-slate-50">
                  <span class="text-slate-500 block text-[10px]">Perlu Remedial</span>
                  <strong class="text-rose-600 text-sm">{{ printStats.remedialCount }} Siswa</strong>
                </div>
                <div class="p-2 border border-slate-300 rounded bg-slate-50">
                  <span class="text-slate-500 block text-[10px]">Rata-rata / Tertinggi / Terendah</span>
                  <strong class="text-slate-800 text-sm">{{ printStats.avgScore }} / {{ printStats.maxScore }} / {{ printStats.minScore }}</strong>
                </div>
              </div>
            </div>

            <!-- 6. LEMBAR TANDA TANGAN RESMI -->
            <div class="pt-6 text-xs text-slate-800">
              <div class="grid grid-cols-2 gap-8 text-center">
                <div>
                  <div class="invisible select-none mb-1">Ciomas, {{ getPrintDateFormatted() }}</div>
                  <div class="font-bold">Mengetahui,</div>
                  <div>Kepala MTs Al - Hasanah</div>
                  <div style="height: 55px; min-height: 55px;" class="flex items-center justify-center">&nbsp;</div>
                  <div class="font-black text-slate-900 underline">{{ schoolProfile?.principal_name || 'Kepala Madrasah' }}</div>
                </div>

                <div>
                  <div class="font-medium mb-1">Ciomas, {{ getPrintDateFormatted() }}</div>
                  <div class="font-bold">Guru Pengampu,</div>
                  <div>Mata Pelajaran {{ activeExam.subject?.name || '' }}</div>
                  <div style="height: 55px; min-height: 55px;" class="flex items-center justify-center">&nbsp;</div>
                  <div class="font-black text-slate-900 underline">{{ activeExam.teacher?.full_name || activeExam.teacher?.name || 'Guru Mata Pelajaran' }}</div>
                </div>
              </div>
            </div>

          </div>
        </div>
      </div>
    </div>

    <!-- PRINT PREVIEW MODAL: LAPORAN ANALISIS BUTIR SOAL & GRAFIK DAYA SERAP -->
    <div v-if="showAnalysisPrintModal && activeExam" class="fixed inset-0 bg-slate-900/80 backdrop-blur-sm z-[70] flex flex-col p-2 sm:p-6 overflow-hidden">
      <div class="bg-white rounded-3xl shadow-2xl w-full max-w-7xl mx-auto flex flex-col h-full max-h-full overflow-hidden border border-slate-200">
        <!-- Modal Toolbar Header -->
        <div class="no-print px-5 sm:px-8 py-3.5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50 flex-shrink-0 z-20">
          <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-2xl bg-teal-600 text-white flex items-center justify-center shadow-md shadow-teal-600/20 flex-shrink-0">
              <BarChart2 class="w-5 h-5" />
            </div>
            <div>
              <div class="flex items-center gap-2 flex-wrap">
                <h3 class="text-sm font-black text-slate-800 font-lexend uppercase tracking-wider">
                  Pratinjau Laporan Analisis Butir Soal & Grafik
                </h3>
                <span
                  :class="selectedAnalysisPaperSize === 'f4' ? 'bg-teal-100 text-teal-800 border-teal-300' : 'bg-emerald-100 text-emerald-800 border-emerald-300'"
                  class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border flex items-center gap-1"
                >
                  <span class="w-1.5 h-1.5 rounded-full" :class="selectedAnalysisPaperSize === 'f4' ? 'bg-teal-600' : 'bg-emerald-600'"></span>
                  {{ selectedAnalysisPaperSize === 'f4' ? 'Ukuran F4 / Folio (33 × 21.5 cm)' : 'Ukuran A4 (29.7 × 21 cm)' }}
                </span>
              </div>
              <p class="text-xs text-slate-500 font-medium">Laporan resmi analisis kesukaran, daya pembeda, dan visual grafik batang daya serap kelas.</p>
            </div>
          </div>

          <div class="flex items-center gap-2 flex-wrap justify-end">
            <!-- Pilihan Ukuran Kertas (A4 / F4) -->
            <div class="flex items-center bg-slate-200/90 p-1 rounded-xl border border-slate-300 shadow-inner">
              <button
                type="button"
                @click="selectedAnalysisPaperSize = 'f4'"
                :class="selectedAnalysisPaperSize === 'f4' ? 'bg-white text-teal-800 shadow font-black' : 'text-slate-600 hover:text-slate-900 font-semibold'"
                class="px-3 py-1.5 rounded-lg text-xs transition-all flex items-center gap-1.5 cursor-pointer"
                title="Kertas F4 / Folio Lanskap (330 x 215 mm) - Standar madrasah, grafik & tabel lebih lega tanpa terpotong"
              >
                <span>F4 / Folio</span>
                <span class="px-1.5 py-0.2 bg-teal-100 text-teal-800 text-[9px] font-black rounded-full uppercase tracking-tighter">Rekomendasi</span>
              </button>
              <button
                type="button"
                @click="selectedAnalysisPaperSize = 'a4'"
                :class="selectedAnalysisPaperSize === 'a4' ? 'bg-white text-slate-900 shadow font-black' : 'text-slate-600 hover:text-slate-900 font-semibold'"
                class="px-3 py-1.5 rounded-lg text-xs transition-all flex items-center gap-1.5 cursor-pointer"
                title="Kertas A4 Lanskap (297 x 210 mm)"
              >
                <span>A4</span>
              </button>
            </div>

            <button
              @click="printAnalysisDocument"
              type="button"
              class="px-4 sm:px-5 py-2.5 bg-teal-600 hover:bg-teal-700 active:scale-95 text-white font-bold rounded-xl text-xs transition-all shadow-md shadow-teal-600/20 flex items-center gap-2 cursor-pointer"
            >
              <Printer class="w-4 h-4" />
              <span>Cetak / Simpan PDF</span>
            </button>

            <button
              @click="showAnalysisPrintModal = false"
              type="button"
              class="px-4 py-2.5 bg-slate-200 hover:bg-slate-300 active:scale-95 text-slate-700 font-bold rounded-xl text-xs transition-colors cursor-pointer"
            >
              Tutup
            </button>
          </div>
        </div>

        <!-- Canvas Area -->
        <div class="flex-1 overflow-auto bg-slate-200/90 p-4 sm:p-8 flex justify-start xl:justify-center items-start">
          <div
            id="printableAnalysisSheet"
            :class="selectedAnalysisPaperSize === 'f4' ? 'w-[1240px] min-w-[1240px]' : 'w-[1080px] min-w-[1080px]'"
            class="printable-recap-sheet bg-white p-8 sm:p-10 shadow-2xl border border-slate-300 text-slate-900 rounded-xl space-y-5 my-2 transition-all duration-200"
          >
            <!-- 1. KOP RESMI MADRASAH DENGAN GARIS GANDA -->
            <div class="flex items-center gap-5 border-b-4 border-double border-slate-900 pb-3">
              <div class="w-20 h-20 flex-shrink-0 flex items-center justify-center">
                <img
                  v-if="schoolProfile?.app_logo_url || schoolProfile?.app_logo"
                  :src="schoolProfile?.app_logo_url || getImageUrl(schoolProfile?.app_logo)"
                  class="w-full h-full object-contain"
                  alt="Logo Madrasah"
                />
                <div v-else class="w-18 h-18 rounded-2xl bg-teal-800 text-white flex items-center justify-center font-black text-xl shadow-md">
                  MTS
                </div>
              </div>
              <div class="text-center flex-1 pr-6 sm:pr-14">
                <div class="text-xs sm:text-sm font-bold tracking-widest text-slate-700 uppercase">
                  {{ schoolProfile?.school_foundation || 'YAYASAN PENDIDIKAN ISLAM AL-HASANAH' }}
                </div>
                <div class="text-lg sm:text-2xl font-black tracking-wide text-slate-900 uppercase my-0.5">
                  {{ schoolProfile?.school_name || 'MADRASAH TSANAWIYAH AL - HASANAH' }}
                </div>
                <div class="text-[11px] sm:text-xs font-semibold text-slate-600">
                  {{ cleanKopTagline(schoolProfile?.school_tagline) }} • Status: {{ schoolProfile?.school_accreditation || 'TERAKREDITASI A' }}
                </div>
                <div class="text-[10px] sm:text-[11px] text-slate-500">
                  {{ schoolProfile?.school_address || 'Jl. Ciapus Sukamakmur No.05, Ciomas, Bogor' }}
                </div>
                <div class="text-[9px] sm:text-[10px] text-slate-500 font-mono">
                  Telp: {{ schoolProfile?.school_phone || '081617666017' }} • Email: {{ schoolProfile?.school_email || 'mtsalhasanah.ciomas@gmail.com' }}
                </div>
              </div>
            </div>

            <!-- 2. JUDUL LEMBAR ANALISIS -->
            <div class="text-center space-y-1">
              <h2 class="text-base sm:text-lg font-black text-slate-900 tracking-wide uppercase underline">
                Laporan Analisis Butir Soal & Daya Serap Asesmen
              </h2>
              <p class="text-xs sm:text-sm font-bold text-slate-700 uppercase">
                {{ getExamTypeFullName(activeExam.exam_type) }} • SEMESTER {{ formatSemester(activeExam.semester || activeExam.academic_year?.semester) }} • TAHUN PELAJARAN {{ formatAcademicYear(activeExam) }}
              </p>
            </div>

            <!-- 3. METADATA ASESMEN & STATISTIK KELAS -->
            <div class="grid grid-cols-2 gap-x-8 gap-y-1.5 text-xs font-medium border border-slate-300 rounded-lg p-3 bg-slate-50/70">
              <div class="space-y-1">
                <div class="flex"><span class="w-32 font-bold text-slate-700">Mata Pelajaran</span><span class="mr-2">:</span><strong class="text-slate-900">{{ activeExam.subject?.name || '-' }}</strong></div>
                <div class="flex"><span class="w-32 font-bold text-slate-700">Kelas / Rombel</span><span class="mr-2">:</span><strong class="text-slate-900">{{ getExamClassDisplay(activeExam) }}</strong></div>
                <div class="flex"><span class="w-32 font-bold text-slate-700">Guru Pengampu</span><span class="mr-2">:</span><span>{{ activeExam.teacher?.full_name || activeExam.teacher?.name || '-' }}</span></div>
                <div class="flex"><span class="w-32 font-bold text-slate-700">Nama Paket Ujian</span><span class="mr-2">:</span><span>{{ activeExam.title }}</span></div>
              </div>
              <div class="space-y-1">
                <div class="flex"><span class="w-36 font-bold text-slate-700">Jenis Asesmen</span><span class="mr-2">:</span><strong class="text-slate-900">{{ getExamTypeFullName(activeExam.exam_type) }}</strong></div>
                <div class="flex"><span class="w-36 font-bold text-slate-700">KKM / KKTP</span><span class="mr-2">:</span><strong class="text-teal-900 bg-teal-100/70 px-2 py-0.5 rounded border border-teal-300">{{ activeExam.kkm }}</strong></div>
                <div class="flex"><span class="w-36 font-bold text-slate-700">Peserta / Rata-rata</span><span class="mr-2">:</span><span class="font-bold">{{ analysisData?.summary?.total_students || activeStudents.length }} Siswa • Rata-rata: {{ analysisData?.summary?.avg_score || '-' }}</span></div>
                <div class="flex"><span class="w-36 font-bold text-slate-700">Ketuntasan Kelas</span><span class="mr-2">:</span><span class="font-bold text-emerald-700">{{ analysisData?.summary?.passed_count || 0 }} Tuntas ({{ analysisData?.summary?.pass_percentage || 0 }}%) • Rem: {{ analysisData?.summary?.remedial_count || 0 }}</span></div>
              </div>
            </div>

            <!-- 4. VISUAL GRAFIK BATANG DAYA SERAP CETAK -->
            <div class="border border-slate-300 rounded-lg p-4 bg-white space-y-2 break-inside-avoid">
              <div class="flex items-center justify-between border-b border-slate-200 pb-1.5">
                <div class="text-xs font-black text-slate-800 uppercase tracking-wider flex items-center gap-2">
                  <span>Grafik Daya Serap per Butir Soal (% Siswa Menjawab Benar)</span>
                </div>
                <div class="flex items-center gap-3 text-[10px] font-bold">
                  <span class="flex items-center gap-1 text-emerald-700"><span class="w-2.5 h-2.5 rounded-sm bg-emerald-500 inline-block"></span> Mudah (&ge; 70%)</span>
                  <span class="flex items-center gap-1 text-amber-700"><span class="w-2.5 h-2.5 rounded-sm bg-amber-400 inline-block"></span> Sedang (30%-70%)</span>
                  <span class="flex items-center gap-1 text-rose-700"><span class="w-2.5 h-2.5 rounded-sm bg-rose-500 inline-block"></span> Sukar (&le; 30%)</span>
                </div>
              </div>

              <!-- Graphic Bars -->
              <div class="pt-5 pb-2 pl-7 pr-1">
                <div class="flex items-end gap-[2px] sm:gap-1 h-36 border-b-2 border-slate-800 pb-1 relative w-full">
                  <!-- Guideline 70% -->
                  <div class="absolute inset-x-0 bottom-[70%] border-b border-dashed border-emerald-400 pointer-events-none">
                    <span class="absolute -left-6 -top-2 text-[8px] font-bold text-emerald-700 bg-white px-0.5">70%</span>
                  </div>
                  <!-- Guideline 30% -->
                  <div class="absolute inset-x-0 bottom-[30%] border-b border-dashed border-rose-400 pointer-events-none">
                    <span class="absolute -left-6 -top-2 text-[8px] font-bold text-rose-700 bg-white px-0.5">30%</span>
                  </div>

                  <!-- Bars -->
                  <div
                    v-for="qa in analysisQuestions"
                    :key="qa.question_number"
                    class="flex-1 flex flex-col items-center justify-end h-full min-w-0 overflow-hidden"
                  >
                    <!-- Percentage label -->
                    <span
                      class="text-[6.5px] sm:text-[7.5px] font-black leading-none whitespace-nowrap"
                      :class="[
                        qa.difficulty_index >= 0.70 ? 'text-emerald-700' :
                        qa.difficulty_index >= 0.30 ? 'text-amber-700' : 'text-rose-700'
                      ]"
                    >
                      {{ Math.round(qa.difficulty_index * 100) }}%
                    </span>

                    <!-- The Printable Bar -->
                    <div
                      class="w-full rounded-t-sm"
                      :class="[
                        qa.difficulty_index >= 0.70 ? 'bg-emerald-500' :
                        qa.difficulty_index >= 0.30 ? 'bg-amber-400' : 'bg-rose-500'
                      ]"
                      :style="{ height: Math.max(5, Math.round(qa.difficulty_index * 100)) + '%' }"
                    ></div>

                    <!-- Question label -->
                    <span class="text-[7px] sm:text-[8px] font-black text-slate-800 mt-1 leading-tight whitespace-nowrap">
                      #{{ qa.question_number }}
                    </span>
                    <span
                      class="block w-full truncate text-center text-[6.5px] sm:text-[7px] text-teal-800 font-mono font-bold -mt-0.5 leading-tight"
                      :title="qa.correct_answer || '-'"
                    >
                      {{ formatAnalysisChartKey(qa) }}
                    </span>
                  </div>
                </div>
              </div>
            </div>

            <!-- 5. TABEL REKAPITULASI ANALISIS BUTIR SOAL LENGKAP -->
            <div class="overflow-x-auto">
              <table class="w-full text-left text-[10px] border-collapse border border-slate-400 bg-white">
                <thead>
                  <tr class="bg-slate-100 text-slate-900 uppercase font-black text-center text-[10px]">
                    <th class="border border-slate-400 px-2 py-1.5 w-8">No</th>
                    <th class="border border-slate-400 px-2 py-1.5 w-24">Bentuk Soal</th>
                    <th class="border border-slate-400 px-2 py-1.5 w-14">Kunci</th>
                    <th class="border border-slate-400 px-2 py-1.5 w-16">Benar (B)</th>
                    <th class="border border-slate-400 px-2 py-1.5 w-16">Salah (S)</th>
                    <th class="border border-slate-400 px-2 py-1.5 w-20">Daya Serap</th>
                    <th class="border border-slate-400 px-2 py-1.5 w-20">Indeks (P)</th>
                    <th class="border border-slate-400 px-2 py-1.5 w-24">Tingkat Kesukaran</th>
                    <th class="border border-slate-400 px-2 py-1.5 w-20">Pembeda (D)</th>
                    <th class="border border-slate-400 px-2 py-1.5 w-28">Kategori Pembeda</th>
                    <th class="border border-slate-400 px-2 py-1.5">Rekomendasi Tindak Lanjut</th>
                  </tr>
                </thead>
                <tbody>
                  <tr
                    v-for="qa in analysisQuestions"
                    :key="qa.question_number"
                    class="border-b border-slate-300 hover:bg-slate-50"
                  >
                    <td class="border border-slate-300 px-2 py-1 text-center font-bold">{{ qa.question_number }}</td>
                    <td class="border border-slate-300 px-2 py-1 text-center font-medium">{{ questionTypeLabel(qa.question_type) }}</td>
                    <td class="border border-slate-300 px-2 py-1 text-center font-black text-teal-800 font-mono max-w-[160px] break-words">{{ formatAnalysisTableKey(qa) }}</td>
                    <td class="border border-slate-300 px-2 py-1 text-center font-bold text-emerald-700">{{ qa.correct_count }}</td>
                    <td class="border border-slate-300 px-2 py-1 text-center font-bold text-rose-700">{{ qa.wrong_count }}</td>
                    <td class="border border-slate-300 px-2 py-1 text-center font-black">
                      {{ Math.round(qa.difficulty_index * 100) }}%
                    </td>
                    <td class="border border-slate-300 px-2 py-1 text-center font-mono font-bold">{{ qa.difficulty_index }}</td>
                    <td class="border border-slate-300 px-2 py-1 text-center font-bold">
                      <span
                        :class="[
                          qa.difficulty_category === 'Mudah' ? 'text-emerald-700' :
                          qa.difficulty_category === 'Sedang' ? 'text-amber-700' : 'text-rose-700'
                        ]"
                      >
                        {{ qa.difficulty_category }}
                      </span>
                    </td>
                    <td class="border border-slate-300 px-2 py-1 text-center font-mono font-bold">{{ qa.discrimination_index }}</td>
                    <td class="border border-slate-300 px-2 py-1 text-center">{{ qa.discrimination_category }}</td>
                    <td class="border border-slate-300 px-2 py-1 text-center font-medium">
                      <span v-if="qa.difficulty_index < 0.30" class="text-rose-700 font-bold">
                        Prioritas Remedial
                      </span>
                      <span v-else-if="qa.discrimination_index < 0.20" class="text-amber-700 font-semibold">
                        Perlu Revisi Butir
                      </span>
                      <span v-else class="text-emerald-700 font-semibold">
                        Diterima Baik
                      </span>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>

            <!-- 6. KESIMPULAN & TINDAK LANJUT -->
            <div class="border border-slate-300 rounded-lg p-3 bg-slate-50 text-xs space-y-1.5 break-inside-avoid">
              <div class="font-black text-slate-800 uppercase tracking-wider">Kesimpulan Komposisi & Evaluasi Guru:</div>
              <div class="grid grid-cols-3 gap-2 text-[11px]">
                <div class="p-2 border border-slate-200 rounded bg-white">
                  <span class="text-slate-500 block text-[10px]">Soal Kategori Mudah:</span>
                  <strong class="text-emerald-700 text-sm">{{ difficultyDistribution.mudah }} Butir ({{ difficultyDistribution.mudahPct }}%)</strong>
                </div>
                <div class="p-2 border border-slate-200 rounded bg-white">
                  <span class="text-slate-500 block text-[10px]">Soal Kategori Sedang:</span>
                  <strong class="text-amber-700 text-sm">{{ difficultyDistribution.sedang }} Butir ({{ difficultyDistribution.sedangPct }}%)</strong>
                </div>
                <div class="p-2 border border-slate-200 rounded bg-white">
                  <span class="text-slate-500 block text-[10px]">Soal Kategori Sukar:</span>
                  <strong class="text-rose-700 text-sm">{{ difficultyDistribution.sukar }} Butir ({{ difficultyDistribution.sukarPct }}%)</strong>
                </div>
              </div>
              <div v-if="difficultyDistribution.hardQuestions.length > 0" class="text-[11px] text-rose-800 pt-1 font-medium">
                * Catatan: Butir soal nomor <strong>{{ difficultyDistribution.hardQuestions.map(n => '#' + n).join(', ') }}</strong> memiliki tingkat kesalahan tinggi (&gt; 70% salah). Diperlukan pendalaman konsep pada materi terkait dalam remedial klasikal.
              </div>
            </div>

            <!-- 7. TANDA TANGAN RESMI -->
            <div class="pt-4 text-xs text-slate-800 break-inside-avoid">
              <div class="grid grid-cols-2 gap-8 text-center">
                <div>
                  <div class="invisible select-none mb-1">Ciomas, {{ getPrintDateFormatted() }}</div>
                  <div class="font-bold">Mengetahui,</div>
                  <div>Kepala MTs Al - Hasanah</div>
                  <div style="height: 55px; min-height: 55px;" class="flex items-center justify-center">&nbsp;</div>
                  <div class="font-black text-slate-900 underline">{{ schoolProfile?.principal_name || 'Kepala Madrasah' }}</div>
                </div>

                <div>
                  <div class="font-medium mb-1">Ciomas, {{ getPrintDateFormatted() }}</div>
                  <div class="font-bold">Guru Pengampu,</div>
                  <div>Mata Pelajaran {{ activeExam.subject?.name || '' }}</div>
                  <div style="height: 55px; min-height: 55px;" class="flex items-center justify-center">&nbsp;</div>
                  <div class="font-black text-slate-900 underline">{{ activeExam.teacher?.full_name || activeExam.teacher?.name || 'Guru Mata Pelajaran' }}</div>
                </div>
              </div>
            </div>

          </div>
        </div>
      </div>
    </div>

    <!-- PRINT PREVIEW MODAL: REKAPITULASI NILAI JADI (STANDAR RAPOR BEBAS REMEDIAL) -->
    <div v-if="showAdjustedPrintModal && activeExam" class="fixed inset-0 bg-slate-900/80 backdrop-blur-sm z-[70] flex flex-col p-2 sm:p-6 overflow-hidden">
      <div class="bg-white rounded-3xl shadow-2xl w-full max-w-7xl mx-auto flex flex-col h-full max-h-full overflow-hidden border border-slate-200">
        <!-- Modal Toolbar Header -->
        <div class="no-print px-5 sm:px-8 py-3.5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50 flex-shrink-0 z-20">
          <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-2xl bg-amber-500 text-white flex items-center justify-center shadow-md shadow-amber-500/20 flex-shrink-0">
              <Award class="w-5 h-5" />
            </div>
            <div>
              <div class="flex items-center gap-2 flex-wrap">
                <h3 class="text-sm font-black text-slate-800 font-lexend uppercase tracking-wider">
                  Pratinjau Lembar Rekapitulasi Nilai Jadi
                </h3>
                <span
                  :class="selectedAdjustedPaperSize === 'f4' ? 'bg-teal-100 text-teal-800 border-teal-300' : 'bg-emerald-100 text-emerald-800 border-emerald-300'"
                  class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border flex items-center gap-1"
                >
                  <span class="w-1.5 h-1.5 rounded-full" :class="selectedAdjustedPaperSize === 'f4' ? 'bg-teal-600' : 'bg-emerald-600'"></span>
                  {{ (selectedAdjustedPaperSize === 'f4' ? 'Ukuran F4 / Folio (33 × 21.5 cm)' : 'Ukuran A4 (29.7 × 21 cm)') + (selectedAdjustedOrientation === 'portrait' ? ' • Potret' : ' • Lanskap') }}
                </span>
              </div>
              <p class="text-xs text-slate-500 font-medium">Dokumen rekapitulasi nilai akhir siap setor rapor & kurikulum dengan tingkat ketuntasan 100%.</p>
            </div>
          </div>

          <div class="flex items-center gap-2 flex-wrap justify-end">
            <!-- Rombel Filter inside Adjusted Print Modal -->
            <div v-if="studentRombelTabs.length > 2" class="flex items-center bg-slate-200/90 p-1 rounded-xl border border-slate-300 shadow-inner">
              <button
                v-for="rtab in studentRombelTabs"
                :key="'adj-print-rombel-' + rtab.key"
                type="button"
                @click="selectedStudentRombel = rtab.key"
                :class="selectedStudentRombel === rtab.key ? 'bg-white text-amber-800 shadow font-black' : 'text-slate-600 hover:text-slate-900 font-semibold'"
                class="px-2.5 py-1.5 rounded-lg text-xs transition-all cursor-pointer"
              >
                {{ rtab.key === 'all' ? 'Semua' : rtab.key }}
              </button>
            </div>

            <!-- Pilihan Ukuran Kertas (F4 / A4) & Orientasi (Potret / Lanskap) -->
            <div class="flex items-center gap-1.5 flex-wrap">
              <div class="flex items-center bg-slate-200/90 p-1 rounded-xl border border-slate-300 shadow-inner">
                <button
                  type="button"
                  @click="selectedAdjustedPaperSize = 'f4'"
                  :class="selectedAdjustedPaperSize === 'f4' ? 'bg-white text-amber-800 shadow font-black' : 'text-slate-600 hover:text-slate-900 font-semibold'"
                  class="px-3 py-1.5 rounded-lg text-xs transition-all flex items-center gap-1.5 cursor-pointer"
                  title="Kertas F4 / Folio (330 x 215 mm) - Rekomendasi standar madrasah"
                >
                  <span>F4 / Folio</span>
                  <span class="px-1.5 py-0.2 bg-amber-100 text-amber-800 text-[9px] font-black rounded-full uppercase tracking-tighter">Rekomendasi</span>
                </button>
                <button
                  type="button"
                  @click="selectedAdjustedPaperSize = 'a4'"
                  :class="selectedAdjustedPaperSize === 'a4' ? 'bg-white text-slate-900 shadow font-black' : 'text-slate-600 hover:text-slate-900 font-semibold'"
                  class="px-3 py-1.5 rounded-lg text-xs transition-all flex items-center gap-1.5 cursor-pointer"
                  title="Kertas A4 (297 x 210 mm)"
                >
                  <span>A4</span>
                </button>
              </div>

              <div class="flex items-center bg-slate-200/90 p-1 rounded-xl border border-slate-300 shadow-inner">
                <button
                  type="button"
                  @click="selectedAdjustedOrientation = 'portrait'"
                  :class="selectedAdjustedOrientation === 'portrait' ? 'bg-white text-amber-800 shadow font-black' : 'text-slate-600 hover:text-slate-900 font-semibold'"
                  class="px-2.5 py-1.5 rounded-lg text-xs transition-all flex items-center gap-1 cursor-pointer"
                  title="Format Potret (Tegak) - Sangat cocok untuk daftar nilai rapor"
                >
                  <span>Potret (Tegak)</span>
                </button>
                <button
                  type="button"
                  @click="selectedAdjustedOrientation = 'landscape'"
                  :class="selectedAdjustedOrientation === 'landscape' ? 'bg-white text-slate-900 shadow font-black' : 'text-slate-600 hover:text-slate-900 font-semibold'"
                  class="px-2.5 py-1.5 rounded-lg text-xs transition-all flex items-center gap-1 cursor-pointer"
                  title="Format Lanskap (Mendatar)"
                >
                  <span>Lanskap</span>
                </button>
              </div>
            </div>

            <button
              @click="printAdjustedDocument"
              type="button"
              class="px-4 sm:px-5 py-2.5 bg-amber-600 hover:bg-amber-700 active:scale-95 text-white font-bold rounded-xl text-xs transition-all shadow-md shadow-amber-600/20 flex items-center gap-2 cursor-pointer"
            >
              <Printer class="w-4 h-4" />
              <span>Cetak / Simpan PDF</span>
            </button>

            <button
              @click="showAdjustedPrintModal = false"
              type="button"
              class="px-4 py-2.5 bg-slate-200 hover:bg-slate-300 active:scale-95 text-slate-700 font-bold rounded-xl text-xs transition-colors cursor-pointer"
            >
              Tutup
            </button>
          </div>
        </div>

        <!-- Canvas Area -->
        <div class="flex-1 overflow-auto bg-slate-200/90 p-4 sm:p-8 flex justify-start xl:justify-center items-start">
          <div
            id="printableAdjustedSheet"
            :class="selectedAdjustedOrientation === 'portrait' ? (selectedAdjustedPaperSize === 'f4' ? 'w-[860px] min-w-[860px]' : 'w-[820px] min-w-[820px]') : (selectedAdjustedPaperSize === 'f4' ? 'w-[1240px] min-w-[1240px]' : 'w-[1080px] min-w-[1080px]')"
            class="printable-recap-sheet bg-white p-8 sm:p-10 shadow-2xl border border-slate-300 text-slate-900 rounded-xl space-y-5 my-2 transition-all duration-200"
          >
            <!-- 1. KOP RESMI MADRASAH DENGAN GARIS GANDA -->
            <div class="flex items-center gap-5 border-b-4 border-double border-slate-900 pb-3">
              <div class="w-20 h-20 flex-shrink-0 flex items-center justify-center">
                <img
                  v-if="schoolProfile?.app_logo_url || schoolProfile?.app_logo"
                  :src="schoolProfile?.app_logo_url || getImageUrl(schoolProfile?.app_logo)"
                  class="w-full h-full object-contain"
                  alt="Logo Madrasah"
                />
                <div v-else class="w-18 h-18 rounded-2xl bg-teal-800 text-white flex items-center justify-center font-black text-xl shadow-md">
                  MTS
                </div>
              </div>
              <div class="text-center flex-1 pr-6 sm:pr-14">
                <div class="text-xs sm:text-sm font-bold tracking-widest text-slate-700 uppercase">
                  {{ schoolProfile?.school_foundation || 'YAYASAN PENDIDIKAN ISLAM AL-HASANAH' }}
                </div>
                <div class="text-lg sm:text-2xl font-black tracking-wide text-slate-900 uppercase my-0.5">
                  {{ schoolProfile?.school_name || 'MADRASAH TSANAWIYAH AL - HASANAH' }}
                </div>
                <div class="text-[11px] sm:text-xs font-semibold text-slate-600">
                  {{ cleanKopTagline(schoolProfile?.school_tagline) }} • Status: {{ schoolProfile?.school_accreditation || 'TERAKREDITASI A' }}
                </div>
                <div class="text-[10px] sm:text-[11px] text-slate-500">
                  {{ schoolProfile?.school_address || 'Jl. Ciapus Sukamakmur No.05, Ciomas, Bogor' }}
                </div>
                <div class="text-[9px] sm:text-[10px] text-slate-500 font-mono">
                  Telp: {{ schoolProfile?.school_phone || '081617666017' }} • Email: {{ schoolProfile?.school_email || 'mtsalhasanah.ciomas@gmail.com' }}
                </div>
              </div>
            </div>

            <!-- 2. JUDUL LEMBAR NILAI JADI -->
            <div class="text-center space-y-1">
              <h2 class="text-base sm:text-lg font-black text-slate-900 tracking-wide uppercase underline">
                Daftar Rekapitulasi Nilai Asesmen
              </h2>
              <p class="text-xs sm:text-sm font-bold text-slate-700 uppercase">
                {{ getExamTypeFullName(activeExam.exam_type) }} • SEMESTER {{ formatSemester(activeExam.semester || activeExam.academic_year?.semester) }} • TAHUN PELAJARAN {{ formatAcademicYear(activeExam) }}
              </p>
            </div>

            <!-- 3. METADATA ASESMEN & STATISTIK KELAS -->
            <div class="grid grid-cols-2 gap-x-8 gap-y-1.5 text-xs font-medium border border-slate-300 rounded-lg p-3 bg-slate-50/70">
              <div class="space-y-1">
                <div class="flex"><span class="w-32 font-bold text-slate-700">Mata Pelajaran</span><span class="mr-2">:</span><strong class="text-slate-900">{{ activeExam.subject?.name || '-' }}</strong></div>
                <div class="flex"><span class="w-32 font-bold text-slate-700">Kelas / Rombel</span><span class="mr-2">:</span><strong class="text-slate-900">{{ printClassDisplay }}</strong></div>
                <div class="flex"><span class="w-32 font-bold text-slate-700">Guru Pengampu</span><span class="mr-2">:</span><span>{{ activeExam.teacher?.full_name || activeExam.teacher?.name || '-' }}</span></div>
                <div class="flex"><span class="w-32 font-bold text-slate-700">Nama Paket Ujian</span><span class="mr-2">:</span><span>{{ activeExam.title }}</span></div>
              </div>
              <div class="space-y-1">
                <div class="flex"><span class="w-36 font-bold text-slate-700">Jenis Asesmen</span><span class="mr-2">:</span><strong class="text-slate-900">{{ getExamTypeFullName(activeExam.exam_type) }}</strong></div>
                <div class="flex"><span class="w-36 font-bold text-slate-700">KKM / KKTP Madrasah</span><span class="mr-2">:</span><strong class="text-teal-900 bg-teal-100/70 px-2 py-0.5 rounded border border-teal-300">{{ activeExam.kkm }}</strong></div>
                <div class="flex"><span class="w-36 font-bold text-slate-700">Peserta / Rata-rata Rapor</span><span class="mr-2">:</span><span class="font-bold">{{ adjustedStats.completedStudents }} Siswa • Rata-rata: {{ adjustedStats.adjustedAvg }}</span></div>
                <div class="flex"><span class="w-36 font-bold text-slate-700">Ketuntasan Rapor</span><span class="mr-2">:</span><span class="font-bold text-emerald-700">{{ adjustedStats.adjustedPassedCount }} Siswa Tuntas ({{ adjustedStats.adjustedPassPct }}%) • Rem: 0 Siswa (Tidak Ada)</span></div>
              </div>
            </div>

            <!-- 4. TABEL NILAI JADI LENGKAP (STANDAR RAPOR BEBAS REMEDIAL TANPA NILAI ASLI) -->
            <div class="overflow-x-auto">
              <table class="w-full text-left text-[11px] border-collapse border border-slate-400 bg-white">
                <thead>
                  <tr class="bg-slate-100 text-slate-900 uppercase font-black text-center text-[10px]">
                    <th class="border border-slate-400 px-2 py-2 w-10">No</th>
                    <th class="border border-slate-400 px-3 py-2 w-28">NISN</th>
                    <th class="border border-slate-400 px-3 py-2 text-left">Nama Lengkap Siswa</th>
                    <th class="border border-slate-400 px-2 py-2 w-12">L/P</th>
                    <th class="border border-slate-400 px-3 py-2 w-28 bg-amber-50 text-amber-900 font-black">Nilai Akhir (Rapor)</th>
                    <th class="border border-slate-400 px-2 py-2 w-28">Predikat</th>
                    <th class="border border-slate-400 px-3 py-2 w-24">Status</th>
                    <th class="border border-slate-400 px-3 py-2 text-left">Keterangan</th>
                  </tr>
                </thead>
                <tbody>
                  <tr
                    v-for="(student, idx) in filteredActiveStudents"
                    :key="student.id"
                    class="border-b border-slate-300 hover:bg-slate-50"
                  >
                    <td class="border border-slate-300 px-2 py-1.5 text-center font-bold">{{ idx + 1 }}</td>
                    <td class="border border-slate-300 px-3 py-1.5 text-center font-mono font-medium">{{ student.nisn || '-' }}</td>
                    <td class="border border-slate-300 px-3 py-1.5 text-left font-bold text-slate-900 uppercase">
                      {{ student.name }}
                      <span v-if="isMultiRombelExam && selectedStudentRombel === 'all' && student.origin_class_name && student.origin_class_name !== '-'" class="ml-1 text-[10px] text-teal-700 font-bold normal-case">({{ student.origin_class_name }})</span>
                    </td>
                    <td class="border border-slate-300 px-2 py-1.5 text-center font-medium">{{ student.gender || '-' }}</td>
                    <td class="border border-slate-400 px-3 py-1.5 text-center font-black text-sm bg-amber-50/50 text-slate-900">
                      {{ (student.remedial_score !== null && student.remedial_score !== undefined && student.remedial_score !== '') ? student.remedial_score : (student.total_score !== null ? student.total_score : '-') }}
                    </td>
                    <td class="border border-slate-300 px-2 py-1.5 text-center font-bold whitespace-nowrap">
                      <span class="font-black text-slate-900">
                        {{ getGradePredicate((student.remedial_score !== null && student.remedial_score !== undefined && student.remedial_score !== '') ? student.remedial_score : student.total_score).pred }}
                      </span>
                      <span class="text-[10px] text-slate-600 font-semibold">
                        ({{ getGradePredicate((student.remedial_score !== null && student.remedial_score !== undefined && student.remedial_score !== '') ? student.remedial_score : student.total_score).label }})
                      </span>
                    </td>
                    <td class="border border-slate-300 px-3 py-1.5 text-center font-black">
                      <template v-if="student.has_submitted || student.total_score !== null || student.remedial_score !== null">
                        <span
                          v-if="((student.remedial_score !== null && student.remedial_score !== undefined && student.remedial_score !== '') ? Number(student.remedial_score) : Number(student.total_score || 0)) >= activeExam.kkm"
                          class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[10px] font-black uppercase tracking-wider inline-block"
                        >
                          TUNTAS
                        </span>
                        <span
                          v-else
                          class="px-2 py-0.5 rounded bg-rose-100 text-rose-700 text-[10px] font-black uppercase tracking-wider inline-block"
                        >
                          BELUM TUNTAS
                        </span>
                      </template>
                      <span v-else class="text-slate-400 text-[10px] font-bold">
                        BELUM UJIAN
                      </span>
                    </td>
                    <td class="border border-slate-300 px-3 py-1.5 text-left text-[10px]">
                      <template v-if="student.has_submitted || student.total_score !== null || student.remedial_score !== null">
                        <span
                          v-if="((student.remedial_score !== null && student.remedial_score !== undefined && student.remedial_score !== '') ? Number(student.remedial_score) : Number(student.total_score || 0)) >= activeExam.kkm"
                          class="text-emerald-700 font-semibold"
                        >
                          Memenuhi KKM ({{ activeExam.kkm }})
                        </span>
                        <span
                          v-else
                          class="text-rose-600 font-semibold"
                        >
                          Di Bawah KKM ({{ activeExam.kkm }})
                        </span>
                      </template>
                      <span v-else class="text-slate-400">-</span>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>

            <!-- 5. REKAPITULASI KELAS RINGKAS -->
            <div class="border border-slate-300 rounded-lg p-3 bg-slate-50 text-xs space-y-1 break-inside-avoid">
              <div class="font-black text-slate-800 uppercase tracking-wider">Rekapitulasi Ketercapaian Hasil Belajar:</div>
              <div class="grid grid-cols-4 gap-2 text-[11px] pt-1">
                <div class="p-2 border border-slate-200 rounded bg-white text-center">
                  <span class="text-slate-500 block text-[10px]">Total Peserta:</span>
                  <strong class="text-slate-800 text-sm">{{ filteredActiveStudents.length }} Siswa</strong>
                </div>
                <div class="p-2 border border-slate-200 rounded bg-white text-center">
                  <span class="text-slate-500 block text-[10px]">Rata-rata Nilai Jadi:</span>
                  <strong class="text-teal-800 text-sm">{{ adjustedStats.adjustedAvg }}</strong>
                </div>
                <div class="p-2 border border-slate-200 rounded bg-white text-center">
                  <span class="text-slate-500 block text-[10px]">Siswa Tuntas:</span>
                  <strong class="text-emerald-700 text-sm">{{ adjustedStats.adjustedPassedCount }} Siswa ({{ adjustedStats.adjustedPassPct }}%)</strong>
                </div>
                <div class="p-2 border border-slate-200 rounded bg-white text-center">
                  <span class="text-slate-500 block text-[10px]">Siswa Belum Tuntas:</span>
                  <strong :class="adjustedStats.adjustedRemCount > 0 ? 'text-rose-600' : 'text-slate-700'" class="text-sm">
                    {{ adjustedStats.adjustedRemCount > 0 ? `${adjustedStats.adjustedRemCount} Siswa` : '0 Siswa (Tidak Ada)' }}
                  </strong>
                </div>
              </div>
            </div>

            <!-- 6. TANDA TANGAN RESMI -->
            <div class="pt-4 text-xs text-slate-800 break-inside-avoid">
              <div class="grid grid-cols-2 gap-8 text-center">
                <div>
                  <div class="invisible select-none mb-1">Ciomas, {{ getPrintDateFormatted() }}</div>
                  <div class="font-bold">Mengetahui,</div>
                  <div>Kepala MTs Al - Hasanah</div>
                  <div style="height: 55px; min-height: 55px;" class="flex items-center justify-center">&nbsp;</div>
                  <div class="font-black text-slate-900 underline">{{ schoolProfile?.principal_name || 'Kepala Madrasah' }}</div>
                </div>

                <div>
                  <div class="font-medium mb-1">Ciomas, {{ getPrintDateFormatted() }}</div>
                  <div class="font-bold">Guru Pengampu,</div>
                  <div>Mata Pelajaran {{ activeExam.subject?.name || '' }}</div>
                  <div style="height: 55px; min-height: 55px;" class="flex items-center justify-center">&nbsp;</div>
                  <div class="font-black text-slate-900 underline">{{ activeExam.teacher?.full_name || activeExam.teacher?.name || 'Guru Mata Pelajaran' }}</div>
                </div>
              </div>
            </div>

          </div>
        </div>
      </div>
    </div>

    <!-- MODAL: TARIK DARI BANK SOAL GLOBAL (KHUSUS PER KELAS GURU) -->
    <div v-if="showPullGlobalModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
      <div class="bg-white w-full max-w-2xl rounded-3xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[88vh]">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50">
          <div>
            <h3 class="text-base font-black text-slate-800 font-lexend">Tarik dari Bank Soal Global</h3>
            <p class="text-xs text-slate-500">Ambil naskah soal global (misal Kelas 9) ke kelas yang Anda ampu saja (9A / 9B).</p>
          </div>
          <button @click="showPullGlobalModal = false" class="p-1.5 text-slate-400 hover:text-slate-600 rounded-lg cursor-pointer">
            <X class="w-5 h-5" />
          </button>
        </div>

        <div class="p-4 border-b border-slate-100 bg-white">
          <div class="relative">
            <Search class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" />
            <input
              v-model="pullGlobalSearch"
              type="text"
              placeholder="Cari judul paket atau mata pelajaran global..."
              class="w-full pl-9 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:ring-2 focus:ring-indigo-400"
            />
          </div>
        </div>

        <div class="p-5 overflow-y-auto flex-1 space-y-3 bg-slate-50/50">
          <div v-if="loadingGlobalBank" class="py-10 text-center text-xs text-slate-500">
            Memuat daftar Bank Soal Global...
          </div>
          <div v-else-if="filteredGlobalBankList.length === 0" class="py-10 text-center text-xs text-slate-500 bg-white rounded-2xl border border-dashed border-slate-200">
            Tidak ada paket Bank Soal Global yang ditemukan.
          </div>
          <div
            v-else
            v-for="pkg in filteredGlobalBankList"
            :key="'global-bank-' + pkg.id"
            class="bg-white p-4 rounded-2xl border border-slate-200 shadow-2xs space-y-3"
          >
            <div class="flex items-start justify-between gap-3">
              <div>
                <div class="flex items-center gap-1.5 flex-wrap mb-1">
                  <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold uppercase bg-indigo-50 text-indigo-700 border border-indigo-200">
                    {{ examTypeLabel(pkg.exam_type) }}
                  </span>
                  <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-amber-50 text-amber-800 border border-amber-200">
                    🌐 Kelas {{ pkg.target_grade }} (Global)
                  </span>
                  <span class="text-[10px] font-bold text-slate-500">
                    {{ pkg.questions_count || pkg.total_questions }} Soal &bull; Sem {{ pkg.semester }}
                  </span>
                </div>
                <h4 class="text-sm font-black text-slate-800">{{ pkg.title }}</h4>
                <p class="text-[11px] text-slate-500">
                  {{ pkg.subject?.name }} &bull; Pembuat: {{ pkg.teacher?.full_name || pkg.teacher?.user?.name || 'Guru' }}
                </p>
              </div>
            </div>

            <div class="pt-2 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
              <div class="flex flex-wrap items-center gap-1.5">
                <span class="text-[10px] font-bold text-slate-500 mr-1">Kelas Tujuan:</span>
                <label
                  v-for="cls in pkg.grade_classes"
                  :key="cls.id"
                  class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border text-xs font-bold cursor-pointer transition"
                  :class="(pullClassSelections[pkg.id] || []).includes(cls.id) ? 'bg-teal-50 border-teal-400 text-teal-800' : 'bg-slate-50 border-slate-200 text-slate-600'"
                >
                  <input
                    type="checkbox"
                    :value="cls.id"
                    :checked="(pullClassSelections[pkg.id] || []).includes(cls.id)"
                    @change="togglePullClassSelection(pkg.id, cls.id)"
                    class="rounded text-teal-600 focus:ring-teal-500"
                  />
                  <span>{{ cls.name }}</span>
                  <span
                    v-if="(pkg.teacher_cloned_class_ids || []).includes(cls.id)"
                    class="text-[9px] px-1 py-0.2 rounded bg-emerald-100 text-emerald-700 font-extrabold"
                  >Ada</span>
                </label>
              </div>

              <button
                type="button"
                @click="pullGlobalPackage(pkg)"
                :disabled="isExamTypeLocked(pkg.exam_type) || pullingPackageId === pkg.id || !(pullClassSelections[pkg.id]?.length)"
                class="px-3.5 py-2 bg-teal-600 hover:bg-teal-700 disabled:opacity-50 disabled:cursor-not-allowed text-white font-bold rounded-xl text-xs whitespace-nowrap transition cursor-pointer shadow-2xs"
              >
                <span v-if="isExamTypeLocked(pkg.exam_type)">🔒 Dikunci Kurikulum</span>
                <span v-else>{{ pullingPackageId === pkg.id ? 'Menarik...' : 'Tarik ke Kelas Terpilih' }}</span>
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- MODAL: PECAH PAKET GLOBAL PER ROMBEL (MISAL 9 -> 9A & 9B) -->
    <div v-if="showSplitGlobalModal && splitTargetExam" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
      <div class="bg-white w-full max-w-md rounded-3xl shadow-2xl border border-slate-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50">
          <div>
            <h3 class="text-base font-black text-slate-800 font-lexend">Pecah Paket Global per Kelas</h3>
            <p class="text-xs text-slate-500 line-clamp-1">{{ splitTargetExam.title }}</p>
          </div>
          <button @click="showSplitGlobalModal = false" class="p-1.5 text-slate-400 hover:text-slate-600 rounded-lg cursor-pointer">
            <X class="w-5 h-5" />
          </button>
        </div>
        <div class="p-6 space-y-4">
          <div class="p-3.5 bg-indigo-50 border border-indigo-100 rounded-2xl text-xs text-indigo-800 leading-relaxed">
            Master Bank Soal <strong>Kelas {{ splitTargetExam.target_grade }}</strong> tetap utuh 1 paket di menu Bank Soal, sedangkan di Menu Koreksi akan dipecah terpisah per rombel (jawaban siswa yang sudah ada juga ikut dipindahkan ke rombelnya masing-masing).
          </div>
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-2">Pilih Rombel Tujuan Pecahan:</label>
            <div class="flex flex-wrap gap-2">
              <label
                v-for="cls in splitTargetClasses"
                :key="cls.id"
                class="inline-flex items-center gap-2 px-3 py-2 rounded-xl border text-xs font-bold cursor-pointer transition"
                :class="splitGlobalClassIds.includes(cls.id) ? 'bg-teal-50 border-teal-400 text-teal-800' : 'bg-slate-50 border-slate-200 text-slate-600'"
              >
                <input type="checkbox" :value="cls.id" v-model="splitGlobalClassIds" class="rounded text-teal-600 focus:ring-teal-500" />
                <span>Kelas {{ cls.name }}</span>
              </label>
            </div>
            <p v-if="splitTargetClasses.length === 0" class="text-xs text-rose-600 mt-1">Tidak ditemukan daftar rombel untuk tingkat ini.</p>
          </div>
          <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
            <button
              type="button"
              @click="showSplitGlobalModal = false"
              class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs cursor-pointer"
            >
              Batal
            </button>
            <button
              type="button"
              @click="submitSplitGlobalExam"
              :disabled="splittingGlobal || splitGlobalClassIds.length === 0"
              class="px-5 py-2 bg-teal-600 hover:bg-teal-700 disabled:opacity-50 text-white font-bold rounded-xl text-xs shadow-sm cursor-pointer"
            >
              {{ splittingGlobal ? 'Memecah...' : 'Pecah Sekarang' }}
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { api } from '../api';
import { useAuthStore } from '../stores/auth';
import { formatAnalysisChartKey, formatAnalysisTableKey } from '../utils/examAnalysisFormat';
import { distributeTargetScoreToStudent } from '../utils/examScoreDistributor';
import { useToast } from '../composables/useToast';
import { useConfirm } from '../composables/useConfirm';
import {
  FileCheck2,
  PlusCircle,
  BookOpen,
  Award,
  CheckCircle2,
  AlertCircle,
  Search,
  Sliders,
  Download,
  Trash2,
  ArrowLeft,
  KeyRound,
  BarChart2,
  Send,
  Zap,
  Check,
  FileSpreadsheet,
  X,
  FileText,
  ChevronLeft,
  ChevronRight,
  Sparkles,
  Target,
  Printer,
  Copy,
  RotateCcw,
  Pencil,
  Info,
  LayoutGrid,
  List,
  Layers,
  Calendar,
  Lock,
  Unlock
} from 'lucide-vue-next';

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const toast = useToast();
const { confirm } = useConfirm();

const isKurikulumQuickMode = computed(() => {
  return auth.role === 'kurikulum' || (auth.primaryRole === 'kurikulum' && route.query.mode === 'kurikulum');
});
const isFromKurikulumMonitoring = computed(() => {
  return isKurikulumQuickMode.value && route.query.mode === 'kurikulum';
});

const loading = ref(false);
const exams = ref([]);
const classes = ref([]);
const subjects = ref([]);
const activeAcademicYear = ref(null);
const examCorrectionSettings = ref(null);
const lockedExamTypes = ref([]);
const activeExamType = ref('');
const isExamTypeLocked = (type) => lockedExamTypes.value.includes(type);
const otherTypesLockStatus = computed(() => {
  const other = ['uh', 'pat', 'am', 'quiz'];
  const lockedCount = other.filter((t) => lockedExamTypes.value.includes(t)).length;
  if (lockedCount === other.length) return 'all';
  if (lockedCount > 0) return 'partial';
  return 'open';
});
const getDefaultUnlockedCorrectionType = () => {
  if (activeExamType.value && !isExamTypeLocked(activeExamType.value)) {
    return activeExamType.value;
  }
  const preferred = ['uh', 'sas', 'sts', 'pat', 'am', 'quiz'];
  for (const t of preferred) {
    if (!isExamTypeLocked(t)) return t;
  }
  return 'sas';
};

const selectedGradeKey = computed(() => {
  const foundClass = classes.value.find(c => c.id == examForm.class_room_id);
  if (!foundClass) return null;
  const rawGrade = String(foundClass.grade_level || '').trim();
  if (/7|VII/i.test(rawGrade)) return '7';
  if (/8|VIII/i.test(rawGrade)) return '8';
  if (/9|IX/i.test(rawGrade)) return '9';
  return null;
});

function getSubjectKkmForSelectedClass(subject) {
  if (!subject) return 75;
  const gradeKey = selectedGradeKey.value;
  // 1. KKM spesifik mapel untuk tingkatan kelas tersebut
  if (gradeKey && subject.grade_kkms && subject.grade_kkms[gradeKey] !== undefined) {
    return Number(subject.grade_kkms[gradeKey]);
  }
  // 2. Standar KKM tingkatan kelas dari pengaturan kurikulum
  if (gradeKey && examCorrectionSettings.value) {
    const gradeSettingKey = `default_kkm_${gradeKey}`;
    if (examCorrectionSettings.value[gradeSettingKey] !== undefined) {
      return Number(examCorrectionSettings.value[gradeSettingKey]);
    }
  }
  // 3. Passing grade bawaan mapel
  if (subject.passing_grade) {
    return Number(subject.passing_grade);
  }
  // 4. Default global atau 75
  if (examCorrectionSettings.value?.default_kkm) {
    return Number(examCorrectionSettings.value.default_kkm);
  }
  return 75;
}

const detectedKkmInfo = computed(() => {
  const foundClass = classes.value.find(c => c.id == examForm.class_room_id);
  const found = subjects.value.find(s => s.id == examForm.subject_id);

  let gradeKey = selectedGradeKey.value;

  if (gradeKey) {
    if (found && found.grade_kkms && found.grade_kkms[gradeKey] !== undefined) {
      return {
        label: `Standar Mapel Tkt ${gradeKey}`,
        class: 'bg-emerald-100 text-emerald-800'
      };
    }
    if (examCorrectionSettings.value && examCorrectionSettings.value[`default_kkm_${gradeKey}`] !== undefined) {
      return {
        label: `Standar Tingkat ${gradeKey}`,
        class: 'bg-teal-100 text-teal-800'
      };
    }
  }

  return null;
});

function isLokalClass(c) {
  if (!c) return false;
  const raw = String(c.name || '').trim();
  const lower = raw.toLowerCase();
  const clean = raw.replace(/^(kelas|kls)\s*/i, '').trim().toLowerCase();

  // Standalone numbers 7 and 8 are specifically for Jadwal Lokal
  if (clean === '7' || clean === '8' || lower === 'kelas 7' || lower === 'kelas 8') return true;

  // Kelas 9A & 9B (or 9-A & 9-B) are also used for Jadwal Lokal
  if (clean === '9a' || clean === '9-a' || clean === '9b' || clean === '9-b' || lower === 'kelas 9a' || lower === 'kelas 9-a' || lower === 'kelas 9b' || lower === 'kelas 9-b' || lower === 'ix-a' || lower === 'ix-b') return true;

  // Custom lokal class ids from localStorage if set
  try {
    const customLokalIds = JSON.parse(localStorage.getItem('siakad_lokal_class_ids') || '[]');
    if (Array.isArray(customLokalIds) && customLokalIds.includes(c.id)) return true;
  } catch (e) {}

  // Explicit keywords
  if (lower.includes('lokal') || lower.startsWith('l-') || lower.startsWith('lok-')) return true;

  // If backend marked it as is_lokal
  if (c.is_lokal === true) return true;

  return false;
}

function isUtamaClass(c) {
  if (!c) return false;
  const raw = String(c.name || '').trim();
  const lower = raw.toLowerCase();
  const clean = raw.replace(/^(kelas|kls)\s*/i, '').trim().toLowerCase();

  // Standalone numbers 7 and 8 are strictly for Jadwal Lokal (NOT utama)
  if (clean === '7' || clean === '8' || lower === 'kelas 7' || lower === 'kelas 8') return false;

  // Explicit only lokal
  if (lower.includes('lokal-only') || lower.includes('jadwal-lokal-only')) return false;

  // All regular rombel classes like 9A, 9B, 7A, 7B, 8A, 8B are utama
  return true;
}

function formatClassOptionLabel(c, isLokal = false) {
  if (!c) return '';
  const raw = String(c.name || '').trim();
  const count = (isLokal ? (c.lokal_students_count || c.students_count) : c.students_count) || 0;

  if (isLokal) {
    return `📍 Kelas ${raw} (Tingkat ${c.grade_level}) — ${count} Siswa [Jadwal Lokal]`;
  } else {
    return `🏫 Kelas ${raw} (Tingkat ${c.grade_level}) — ${count} Siswa [Rombel Reguler]`;
  }
}

function isLokalClassName(name) {
  if (!name) return false;
  const match = (classes.value || []).find(c => c.name === name);
  if (match) return isLokalClass(match);

  const raw = String(name).trim();
  const lower = raw.toLowerCase();
  const clean = raw.replace(/^(kelas|kls)\s*/i, '').trim().toLowerCase();

  if (clean === '7' || clean === '8' || lower === 'kelas 7' || lower === 'kelas 8') return true;
  if (clean === '9a' || clean === '9-a' || clean === '9b' || clean === '9-b' || lower === 'ix-a' || lower === 'ix-b') return true;
  if (lower.includes('lokal') || lower.startsWith('l-') || lower.startsWith('lok-')) return true;

  return false;
}

const utamaClasses = computed(() => {
  return (classes.value || []).filter(isUtamaClass);
});

const lokalClasses = computed(() => {
  return (classes.value || []).filter(isLokalClass);
});

function formatAcademicYear(exam) {
  return exam?.academic_year?.year ||
    exam?.academic_year?.name ||
    exam?.academicYear?.year ||
    exam?.academicYear?.name ||
    activeAcademicYear.value?.year ||
    activeAcademicYear.value?.name ||
    '2026/2027';
}

function formatSemester(sem) {
  if (!sem) return 'GANJIL';
  const s = String(sem).toLowerCase().trim();
  if (s === 'odd' || s === 'ganjil' || s === '1') return 'GANJIL';
  if (s === 'even' || s === 'genap' || s === '2') return 'GENAP';
  return s.toUpperCase();
}

const activeExamTypeTab = ref('all'); // 'all', 'sts', 'sas', 'other'

const examTypeCounts = computed(() => {
  const counts = {
    all: exams.value.length,
    sts: 0,
    sas: 0,
    other: 0,
  };
  exams.value.forEach(e => {
    const t = String(e.exam_type || '').toLowerCase();
    if (t === 'sts' || t === 'asts') counts.sts++;
    else if (t === 'sas' || t === 'asas') counts.sas++;
    else counts.other++;
  });
  return counts;
});

function setExamTypeTab(tab) {
  activeExamTypeTab.value = tab;
  filterType.value = '';
}

const viewMode = ref('grid'); // 'grid' (Kartu Asesmen per Kelas) | 'table' (Tabel Ringkas)
const filterClass = ref('');
const filterSubject = ref('');
const filterType = ref('');
const searchQuery = ref('');
const sortBy = ref('oldest'); // 'oldest' (default terlama), 'newest' (terbaru), 'class' (urut kelas)

function getExamClassDisplay(exam) {
  if (!exam) return '-';
  if (exam.target_grade) {
    const g = String(exam.target_grade);
    const regMatches = (utamaClasses.value || []).filter(c => String(c.grade_level) === g);
    const matched = regMatches.length > 0
      ? regMatches
      : (classes.value || []).filter(c => String(c.grade_level) === g);
    const names = matched.map(c => c.name).filter(Boolean);
    return names.length > 0 ? `Kelas ${g} (Global: ${names.join(', ')})` : `Kelas ${g} (Global)`;
  }
  if (isLokalClassName(exam.class_room?.name)) {
    return `Kelas ${exam.class_room.name} (Lokal)`;
  }
  return `Kelas ${exam.class_room?.name || '-'}`;
}

function doesExamMatchClassFilter(exam, selectedRaw) {
  if (selectedRaw === '' || selectedRaw === null || selectedRaw === undefined) return true;
  const selected = String(selectedRaw).trim();
  const examClassId = exam.class_room_id !== null && exam.class_room_id !== undefined ? String(exam.class_room_id).trim() : '';
  const examClassName = exam.class_room?.name ? String(exam.class_room.name).trim() : '';

  if (examClassId !== '' && examClassId === selected) return true;
  if (examClassName !== '' && (
    examClassName.toLowerCase() === selected.toLowerCase() ||
    `kelas ${examClassName}`.toLowerCase() === selected.toLowerCase() ||
    (selected.toLowerCase() === 'kelas lainnya' && !exam.class_room_id)
  )) {
    return true;
  }

  if (exam.target_grade) {
    const selectedCls = (classes.value || []).find(c =>
      String(c.id) === selected ||
      String(c.name || '').toLowerCase() === selected.toLowerCase() ||
      `kelas ${String(c.name || '')}`.toLowerCase() === selected.toLowerCase()
    );
    if (selectedCls && String(selectedCls.grade_level) === String(exam.target_grade)) {
      return true;
    }
  }
  return false;
}

// Tab filter kelas cepat dari seluruh ujian guru
const classTabs = computed(() => {
  if (!exams.value.length) return [];

  const map = new Map();
  const addToTab = (cId, cName, gradeLevel) => {
    if (!map.has(cId)) {
      map.set(cId, {
        id: cId,
        name: cName,
        gradeLevel: gradeLevel || 0,
        count: 0
      });
    }
    map.get(cId).count++;
  };

  exams.value.forEach(item => {
    if (item.target_grade) {
      const g = String(item.target_grade);
      const regMatches = (utamaClasses.value || []).filter(c => String(c.grade_level) === g);
      const matched = regMatches.length > 0
        ? regMatches
        : (classes.value || []).filter(c => String(c.grade_level) === g);
      if (matched.length > 0) {
        matched.forEach(c => addToTab(String(c.id), `Kelas ${c.name}`, c.grade_level));
        return;
      }
    }
    const cId = item.class_room_id ? String(item.class_room_id) : 'other';
    const cName = item.class_room?.name ? `Kelas ${item.class_room.name}` : 'Kelas Lainnya';
    addToTab(cId, cName, item.class_room?.grade_level || 0);
  });

  const list = Array.from(map.values()).sort((a, b) => {
    if (a.gradeLevel !== b.gradeLevel) return a.gradeLevel - b.gradeLevel;
    return a.name.localeCompare(b.name, undefined, { numeric: true });
  });

  return [
    { id: '', name: 'Semua Kelas', count: exams.value.length },
    ...list
  ];
});

const showPrintModal = ref(false);
const schoolProfile = ref(null);
const selectedPaperSize = ref('f4'); // 'f4' (rekomendasi folio) atau 'a4'
const showAnalysisPrintModal = ref(false);
const selectedAnalysisPaperSize = ref('f4'); // 'f4' (rekomendasi folio) atau 'a4'
const analysisDifficultyFilter = ref('all'); // 'all', 'Mudah', 'Sedang', 'Sukar'
const showAdjustedPrintModal = ref(false);
const selectedAdjustedPaperSize = ref('f4'); // 'f4' (rekomendasi folio) atau 'a4'
const selectedAdjustedOrientation = ref('portrait'); // 'portrait' (rekomendasi daftar nilai) atau 'landscape'

function cleanKopTagline(tagline) {
  if (!tagline) return 'Madrasah Tsanawiyah Al - Hasanah Ciomas';
  return String(tagline).replace(/^portal\s+/i, '').trim();
}

const showCreateModal = ref(false);
const editingExamId = ref(null);
const isEditingExam = computed(() => !!editingExamId.value);
const creatingExam = ref(false);
const examForm = reactive({
  title: '',
  class_room_id: '',
  subject_id: '',
  exam_type: 'uh',
  semester: 'ganjil',
  pg_count: 20,
  pg_point: 1,
  pg_complex_count: 0,
  pg_complex_point: 2,
  true_false_count: 0,
  true_false_point: 1,
  agree_disagree_count: 0,
  agree_disagree_point: 1,
  matching_count: 0,
  matching_point: 2,
  short_answer_count: 0,
  short_answer_point: 2,
  essay_count: 0,
  essay_point: 10,
  total_questions: 20,
  kkm: 75,
  pg_weight: 100,
  essay_weight: 0,
  quick_keys: ''
});

const DEFAULT_CORRECTION_TYPES = [
  { key: 'pg', label: 'Pilihan Ganda (PG)', countField: 'pg_count', pointField: 'pg_point', maxCount: 100, pointLabel: 'Poin/Butir', borderClass: 'border-teal-200/80', titleClass: 'text-teal-800', pointClass: 'text-teal-700', badgeClass: 'text-teal-700 bg-teal-50/80 border-teal-100', colSpanClass: '' },
  { key: 'pg_complex', label: 'PG Kompleks', countField: 'pg_complex_count', pointField: 'pg_complex_point', maxCount: 100, pointLabel: 'Poin/Butir', borderClass: 'border-purple-200/80', titleClass: 'text-purple-800', pointClass: 'text-purple-700', badgeClass: 'text-purple-700 bg-purple-50/80 border-purple-100', colSpanClass: '' },
  { key: 'true_false', label: 'Benar / Salah', countField: 'true_false_count', pointField: 'true_false_point', maxCount: 100, pointLabel: 'Poin/Butir', borderClass: 'border-sky-200/80', titleClass: 'text-sky-800', pointClass: 'text-sky-700', badgeClass: 'text-sky-700 bg-sky-50/80 border-sky-100', colSpanClass: '' },
  { key: 'agree_disagree', label: 'Setuju / Tdk', countField: 'agree_disagree_count', pointField: 'agree_disagree_point', maxCount: 100, pointLabel: 'Poin/Butir', borderClass: 'border-indigo-200/80', titleClass: 'text-indigo-800', pointClass: 'text-indigo-700', badgeClass: 'text-indigo-700 bg-indigo-50/80 border-indigo-100', colSpanClass: '' },
  { key: 'matching', label: 'Menjodohkan', countField: 'matching_count', pointField: 'matching_point', maxCount: 100, pointLabel: 'Poin/Butir', borderClass: 'border-emerald-200/80', titleClass: 'text-emerald-800', pointClass: 'text-emerald-700', badgeClass: 'text-emerald-700 bg-emerald-50/80 border-emerald-100', colSpanClass: '' },
  { key: 'short_answer', label: 'Isian Singkat', countField: 'short_answer_count', pointField: 'short_answer_point', maxCount: 100, pointLabel: 'Poin/Butir', borderClass: 'border-blue-200/80', titleClass: 'text-blue-800', pointClass: 'text-blue-700', badgeClass: 'text-blue-700 bg-blue-50/80 border-blue-100', colSpanClass: '' },
  { key: 'essay', label: 'Uraian / Essay', countField: 'essay_count', pointField: 'essay_point', maxCount: 50, pointLabel: 'Poin Maks/Butir', borderClass: 'border-amber-200/80', titleClass: 'text-amber-800', pointClass: 'text-amber-700', badgeClass: 'text-amber-700 bg-amber-50/80 border-amber-100', colSpanClass: 'col-span-2 sm:col-span-1 md:col-span-2' },
];

const correctionTypes = ref(DEFAULT_CORRECTION_TYPES.map(t => ({ ...t })));
const draggedCorrectionTypeIdx = ref(null);
const dragOverCorrectionTypeIdx = ref(null);

function moveCorrectionType(idx, delta) {
  const targetIdx = idx + delta;
  if (targetIdx < 0 || targetIdx >= correctionTypes.value.length) return;
  const arr = [...correctionTypes.value];
  const [moved] = arr.splice(idx, 1);
  arr.splice(targetIdx, 0, moved);
  correctionTypes.value = arr;
}

function onCorrectionTypeDragStart(idx) {
  draggedCorrectionTypeIdx.value = idx;
}

function onCorrectionTypeDragOver(idx) {
  dragOverCorrectionTypeIdx.value = idx;
}

function onCorrectionTypeDrop(targetIdx) {
  const fromIdx = draggedCorrectionTypeIdx.value;
  draggedCorrectionTypeIdx.value = null;
  dragOverCorrectionTypeIdx.value = null;
  if (fromIdx === null || fromIdx === targetIdx) return;
  const arr = [...correctionTypes.value];
  const [moved] = arr.splice(fromIdx, 1);
  arr.splice(targetIdx, 0, moved);
  correctionTypes.value = arr;
}

function onCorrectionTypeDragEnd() {
  draggedCorrectionTypeIdx.value = null;
  dragOverCorrectionTypeIdx.value = null;
}

function resetCorrectionTypeOrder() {
  correctionTypes.value = DEFAULT_CORRECTION_TYPES.map(t => ({ ...t }));
}

const correctionTypeRanges = computed(() => {
  const map = {};
  let cursor = 1;
  correctionTypes.value.forEach(ct => {
    const count = Math.max(0, Number(examForm[ct.countField]) || 0);
    if (count > 0) {
      const end = cursor + count - 1;
      map[ct.key] = count === 1 ? `No. ${cursor}` : `No. ${cursor}–${end}`;
      cursor = end + 1;
    } else {
      map[ct.key] = null;
    }
  });
  return map;
});

const objectiveTotalCount = computed(() => {
  return (Number(examForm.pg_count) || 0) +
    (Number(examForm.pg_complex_count) || 0) +
    (Number(examForm.true_false_count) || 0) +
    (Number(examForm.agree_disagree_count) || 0) +
    (Number(examForm.matching_count) || 0) +
    (Number(examForm.short_answer_count) || 0);
});

const weightMode = ref('auto'); // 'auto' (Otomatis ikuti poin butir) | 'manual' (Rasio tetap %)
const syncingWeights = ref(false);
const autoSyncWeightsOnKeySave = ref(true);
const useCustomEssayScores = ref(false);
const essayCustomScores = ref([]);

const essayStartNumber = computed(() => {
  let cursor = 1;
  for (const ct of correctionTypes.value) {
    if (ct.key === 'essay') return cursor;
    cursor += Math.max(0, Number(examForm[ct.countField]) || 0);
  }
  return cursor;
});

function syncEssayCustomScoresLength() {
  const count = Math.max(0, Number(examForm.essay_count) || 0);
  const fallback = Number(examForm.essay_point) > 0 ? Number(examForm.essay_point) : 10;
  const next = [];
  for (let i = 0; i < count; i++) {
    const existing = Number(essayCustomScores.value[i]);
    next.push(existing > 0 ? existing : fallback);
  }
  essayCustomScores.value = next;
}

function toggleCustomEssayScores() {
  useCustomEssayScores.value = !useCustomEssayScores.value;
  if (useCustomEssayScores.value) {
    syncEssayCustomScoresLength();
    onCustomEssayScoreInput();
  } else {
    onPointOrCountChange();
  }
}

function onCustomEssayScoreInput() {
  const count = Math.max(0, Number(examForm.essay_count) || 0);
  if (count > 0 && useCustomEssayScores.value) {
    const sum = essayCustomScores.value
      .slice(0, count)
      .reduce((acc, v) => acc + Math.max(0, Number(v) || 0), 0);
    examForm.essay_point = Math.round((sum / count) * 100) / 100;
  }
  updateTotalQuestions();
}

const effectiveEssayTotalPoints = computed(() => {
  const count = Math.max(0, Number(examForm.essay_count) || 0);
  if (count === 0) return 0;
  if (useCustomEssayScores.value && essayCustomScores.value.length > 0) {
    const sum = essayCustomScores.value
      .slice(0, count)
      .reduce((acc, v) => acc + Math.max(0, Number(v) || 0), 0);
    return Math.round(sum * 100) / 100;
  }
  return Math.round(count * (Number(examForm.essay_point) || 0) * 100) / 100;
});

const totalPointsSummary = computed(() => {
  const obj =
    ((Number(examForm.pg_count) || 0) * (Number(examForm.pg_point) || 0)) +
    ((Number(examForm.pg_complex_count) || 0) * (Number(examForm.pg_complex_point) || 0)) +
    ((Number(examForm.true_false_count) || 0) * (Number(examForm.true_false_point) || 0)) +
    ((Number(examForm.agree_disagree_count) || 0) * (Number(examForm.agree_disagree_point) || 0)) +
    ((Number(examForm.matching_count) || 0) * (Number(examForm.matching_point) || 0)) +
    ((Number(examForm.short_answer_count) || 0) * (Number(examForm.short_answer_point) || 0));
  const essay = effectiveEssayTotalPoints.value;
  const total = Math.round((obj + essay) * 100) / 100;
  return {
    obj: Math.round(obj * 100) / 100,
    essay: Math.round(essay * 100) / 100,
    total
  };
});

const effectiveTypeWeights = computed(() => {
  const types = [
    { key: 'pg', label: 'PG Biasa', count: Number(examForm.pg_count) || 0, point: Number(examForm.pg_point) || 1, isEssay: false },
    { key: 'pg_complex', label: 'PG Kompleks', count: Number(examForm.pg_complex_count) || 0, point: Number(examForm.pg_complex_point) || 2, isEssay: false },
    { key: 'true_false', label: 'Benar / Salah', count: Number(examForm.true_false_count) || 0, point: Number(examForm.true_false_point) || 1, isEssay: false },
    { key: 'agree_disagree', label: 'Setuju / Tdk', count: Number(examForm.agree_disagree_count) || 0, point: Number(examForm.agree_disagree_point) || 1, isEssay: false },
    { key: 'matching', label: 'Menjodohkan', count: Number(examForm.matching_count) || 0, point: Number(examForm.matching_point) || 2, isEssay: false },
    { key: 'short_answer', label: 'Isian Singkat', count: Number(examForm.short_answer_count) || 0, point: Number(examForm.short_answer_point) || 2, isEssay: false },
    { key: 'essay', label: 'Uraian / Essay', count: Number(examForm.essay_count) || 0, point: Number(examForm.essay_point) || 10, isEssay: true },
  ];

  const totalObjPoints = types.filter(t => !t.isEssay).reduce((sum, t) => sum + (t.count * t.point), 0);
  const pgWeight = Number(examForm.pg_weight) || 0;
  const essayWeight = Number(examForm.essay_weight) || 0;

  return types.map(t => {
    const totalPoints = t.isEssay
      ? effectiveEssayTotalPoints.value
      : Math.round(t.count * t.point * 100) / 100;
    let effectivePercent = 0;
    if (t.isEssay) {
      effectivePercent = t.count > 0 ? essayWeight : 0;
    } else {
      if (totalObjPoints > 0) {
        effectivePercent = Math.round(((totalPoints / totalObjPoints) * pgWeight) * 10) / 10;
      }
    }
    return {
      ...t,
      totalPoints,
      effectivePercent
    };
  });
});

const typeWeightMap = computed(() => {
  const map = {};
  effectiveTypeWeights.value.forEach(item => {
    map[item.key] = item;
  });
  return map;
});

function syncAutoWeights() {
  const { obj, total } = totalPointsSummary.value;
  if (total <= 0) {
    examForm.pg_weight = 100;
    examForm.essay_weight = 0;
    return;
  }
  const pgPct = Math.round((obj / total) * 10000) / 100;
  const esPct = Math.round((100 - pgPct) * 100) / 100;
  examForm.pg_weight = pgPct;
  examForm.essay_weight = esPct;
}

function setWeightMode(mode) {
  weightMode.value = mode;
  if (mode === 'auto') {
    syncAutoWeights();
  }
}

function onPointOrCountChange() {
  if (useCustomEssayScores.value) {
    syncEssayCustomScoresLength();
  }
  updateTotalQuestions();
}

function updateTotalQuestions() {
  const obj = objectiveTotalCount.value;
  const es = Number(examForm.essay_count) || 0;
  examForm.total_questions = Math.max(1, obj + es);

  if (weightMode.value === 'auto') {
    syncAutoWeights();
  } else {
    if (es === 0) {
      examForm.pg_weight = 100;
      examForm.essay_weight = 0;
    } else if (examForm.pg_weight === 100) {
      examForm.pg_weight = 70;
      examForm.essay_weight = 30;
    }
  }
}

function applyModalPreset(preset) {
  useCustomEssayScores.value = false;
  essayCustomScores.value = [];
  if (preset === 'pg20') {
    examForm.pg_count = 20;
    examForm.pg_point = 1;
    examForm.pg_complex_count = 0;
    examForm.true_false_count = 0;
    examForm.agree_disagree_count = 0;
    examForm.matching_count = 0;
    examForm.short_answer_count = 0;
    examForm.essay_count = 0;
  } else if (preset === 'pg_essay') {
    examForm.pg_count = 15;
    examForm.pg_point = 1;
    examForm.pg_complex_count = 0;
    examForm.true_false_count = 0;
    examForm.agree_disagree_count = 0;
    examForm.matching_count = 0;
    examForm.short_answer_count = 0;
    examForm.essay_count = 5;
    examForm.essay_point = 10;
  } else if (preset === 'akmi') {
    examForm.pg_count = 10;
    examForm.pg_point = 1;
    examForm.pg_complex_count = 3;
    examForm.pg_complex_point = 2;
    examForm.true_false_count = 2;
    examForm.true_false_point = 1;
    examForm.agree_disagree_count = 0;
    examForm.agree_disagree_point = 1;
    examForm.matching_count = 2;
    examForm.matching_point = 2;
    examForm.short_answer_count = 1;
    examForm.short_answer_point = 2;
    examForm.essay_count = 2;
    examForm.essay_point = 10;
  }
  updateTotalQuestions();
}

function onPgWeightInput() {
  if (weightMode.value === 'auto') return;
  const pg = Math.min(100, Math.max(0, Number(examForm.pg_weight) || 0));
  examForm.pg_weight = pg;
  examForm.essay_weight = Math.round((100 - pg) * 100) / 100;
}

function setBobotPreset(pg, essay) {
  weightMode.value = 'manual';
  examForm.pg_weight = pg;
  examForm.essay_weight = essay !== undefined ? essay : Math.round((100 - pg) * 100) / 100;
}

const activeQuestionsPointSummary = computed(() => {
  let objPoints = 0;
  let essayPoints = 0;
  (activeQuestions.value || []).forEach(q => {
    const w = Math.max(0, Number(q.score_weight) || 1);
    if (q.question_type === 'essay') essayPoints += w;
    else objPoints += w;
  });
  const totalPoints = Math.round((objPoints + essayPoints) * 100) / 100;
  const autoPgPct = totalPoints > 0 ? Math.round((objPoints / totalPoints) * 10000) / 100 : 100;
  const autoEssayPct = totalPoints > 0 ? Math.round((100 - autoPgPct) * 100) / 100 : 0;
  return {
    objPoints: Math.round(objPoints * 100) / 100,
    essayPoints: Math.round(essayPoints * 100) / 100,
    totalPoints,
    autoPgPct,
    autoEssayPct,
  };
});

async function syncExistingExamWeightsToPoints() {
  if (!activeExam.value || !activeQuestions.value.length) return;
  let objPts = 0;
  let essayPts = 0;
  activeQuestions.value.forEach(q => {
    const w = Number(q.score_weight) || 1;
    if (q.question_type === 'essay') essayPts += w;
    else objPts += w;
  });
  const total = objPts + essayPts;
  if (total <= 0) return;

  const pgWeight = Math.round((objPts / total) * 10000) / 100;
  const essayWeight = Math.round((100 - pgWeight) * 100) / 100;

  syncingWeights.value = true;
  try {
    await api.put(`/teacher/exam-corrections/${activeExam.value.id}`, {
      title: activeExam.value.title,
      class_room_id: activeExam.value.class_room_id,
      subject_id: activeExam.value.subject_id,
      exam_type: activeExam.value.exam_type,
      semester: activeExam.value.semester || 'ganjil',
      kkm: activeExam.value.kkm ?? 75,
      pg_weight: pgWeight,
      essay_weight: essayWeight,
      description: activeExam.value.description,
      status: activeExam.value.status || 'draft'
    });
    toast.success(`Rasio bobot disesuaikan otomatis (${pgWeight}% Objektif : ${essayWeight}% Uraian) & nilai siswa dihitung ulang!`);
    await openExamDetail(activeExam.value.id);
    await fetchExams();
  } catch (err) {
    toast.error(err.response?.data?.message || 'Gagal menyesuaikan rasio bobot.');
  } finally {
    syncingWeights.value = false;
  }
}

// Active Exam Workspace States
const activeExam = ref(null);
const isLokalExam = computed(() => {
  return isLokalClassName(activeExam.value?.class_room?.name);
});
const activeTab = ref('keys');
const activeQuestions = ref([]);
const activeStudents = ref([]);
const selectedStudentRombel = ref('all');
const studentSearchQuery = ref('');
const studentCorrectionFilter = ref('all'); // 'all' | 'ungraded' | 'graded'
const recentlySavedStudentIds = ref([]);
let savedHighlightTimer = null;

function markStudentsRecentlySaved(ids) {
  const cleanIds = Array.isArray(ids) ? ids.filter(Boolean) : [];
  if (!cleanIds.length) return;
  recentlySavedStudentIds.value = [...new Set(cleanIds)];
  if (savedHighlightTimer) clearTimeout(savedHighlightTimer);
  savedHighlightTimer = setTimeout(() => {
    recentlySavedStudentIds.value = [];
  }, 2200);
}

const studentRombelTabs = computed(() => {
  const list = activeStudents.value || [];
  const countsMap = new Map();
  list.forEach(s => {
    const cls = String(s.origin_class_name || '').trim();
    if (cls && cls !== '-') {
      countsMap.set(cls, (countsMap.get(cls) || 0) + 1);
    }
  });
  const sortedNames = Array.from(countsMap.keys()).sort((a, b) => a.localeCompare(b, undefined, { numeric: true }));
  return [
    { key: 'all', label: 'Semua Rombel', count: list.length },
    ...sortedNames.map(name => ({
      key: name,
      label: `Kelas ${name}`,
      count: countsMap.get(name)
    }))
  ];
});

const isMultiRombelExam = computed(() => {
  return studentRombelTabs.value.length > 2 || Boolean(activeExam.value?.target_grade) || isLokalExam.value;
});

const filteredActiveStudents = computed(() => {
  if (selectedStudentRombel.value === 'all') {
    return activeStudents.value;
  }
  return (activeStudents.value || []).filter(s => s.origin_class_name === selectedStudentRombel.value);
});

function isStudentEffectivelyGraded(student) {
  return Boolean(student?.has_submitted && hasStudentCorrectionInput(student));
}

const studentCorrectionCounts = computed(() => {
  const list = filteredActiveStudents.value || [];
  let graded = 0;
  let ungraded = 0;
  list.forEach(s => {
    if (isStudentEffectivelyGraded(s)) graded += 1;
    else ungraded += 1;
  });
  return { total: list.length, graded, ungraded };
});

function matchesStudentSearchQuery(student, query) {
  const q = String(query || '').trim().toLowerCase();
  if (!q) return true;
  const name = String(student?.name || '').toLowerCase();
  const nisn = String(student?.nisn || '').toLowerCase();
  const cls = String(student?.origin_class_name || '').toLowerCase();
  return name.includes(q) || nisn.includes(q) || cls.includes(q);
}

const displayedGradingStudents = computed(() => {
  return (filteredActiveStudents.value || []).filter(s => {
    const effectivelyGraded = isStudentEffectivelyGraded(s);
    if (studentCorrectionFilter.value === 'graded' && !effectivelyGraded) return false;
    if (studentCorrectionFilter.value === 'ungraded' && effectivelyGraded) return false;
    return matchesStudentSearchQuery(s, studentSearchQuery.value);
  });
});

const displayedAdjustedStudents = computed(() => {
  return (filteredActiveStudents.value || []).filter(s => matchesStudentSearchQuery(s, studentSearchQuery.value));
});

const printClassDisplay = computed(() => {
  if (selectedStudentRombel.value && selectedStudentRombel.value !== 'all') {
    return `Kelas ${selectedStudentRombel.value}`;
  }
  return getExamClassDisplay(activeExam.value);
});
const quickKeyInput = ref('');
const savingKeys = ref(false);
const gradingProcessing = ref(false);
const syncingGrades = ref(false);
const analysisData = ref(null);

const analysisQuestions = computed(() => {
  return analysisData.value?.questions_analysis || [];
});

const filteredAnalysisQuestions = computed(() => {
  const list = analysisQuestions.value;
  if (analysisDifficultyFilter.value === 'all') return list;
  if (analysisDifficultyFilter.value === 'Mudah') return list.filter(q => q.difficulty_category === 'Mudah');
  if (analysisDifficultyFilter.value === 'Sedang') return list.filter(q => q.difficulty_category === 'Sedang');
  if (analysisDifficultyFilter.value === 'Sukar') return list.filter(q => (q.difficulty_category || '').includes('Sukar') || (q.difficulty_category || '').includes('Sulit'));
  return list;
});

const difficultyDistribution = computed(() => {
  const list = analysisQuestions.value;
  let mudah = 0;
  let sedang = 0;
  let sukar = 0;
  const hardQuestions = [];
  const easyQuestions = [];

  list.forEach(q => {
    const p = Number(q.difficulty_index) || 0;
    if (p >= 0.70) {
      mudah++;
      easyQuestions.push(q.question_number);
    } else if (p < 0.30) {
      sukar++;
      hardQuestions.push(q.question_number);
    } else {
      sedang++;
    }
  });

  const total = list.length || 1;
  return {
    total: list.length,
    mudah,
    sedang,
    sukar,
    mudahPct: Math.round((mudah / total) * 100),
    sedangPct: Math.round((sedang / total) * 100),
    sukarPct: Math.round((sukar / total) * 100),
    hardQuestions,
    easyQuestions
  };
});

const adjustedStats = computed(() => {
  const students = filteredActiveStudents.value || [];
  const kkm = Number(activeExam.value?.kkm) || 75;
  
  let totalOrigScore = 0;
  let countOrigScored = 0;
  let origPassed = 0;
  
  let totalAdjScore = 0;
  let countAdjScored = 0;
  let adjPassed = 0;

  students.forEach(s => {
    const raw = (s.total_score !== null && s.total_score !== undefined && s.total_score !== '') ? Number(s.total_score) : null;
    const adj = (s.remedial_score !== null && s.remedial_score !== undefined && s.remedial_score !== '') ? Number(s.remedial_score) : raw;

    if (raw !== null && !isNaN(raw)) {
      totalOrigScore += raw;
      countOrigScored++;
      if (raw >= kkm) origPassed++;
    }

    if (adj !== null && !isNaN(adj)) {
      totalAdjScore += adj;
      countAdjScored++;
      if (adj >= kkm) adjPassed++;
    }
  });

  const originalAvg = countOrigScored > 0 ? (totalOrigScore / countOrigScored).toFixed(1) : '0';
  const originalPassPct = countOrigScored > 0 ? Math.round((origPassed / countOrigScored) * 100) : 0;
  const originalRem = countOrigScored - origPassed;

  const adjustedAvg = countAdjScored > 0 ? (totalAdjScore / countAdjScored).toFixed(1) : '0';
  const adjustedPassPct = countAdjScored > 0 ? Math.round((adjPassed / countAdjScored) * 100) : 0;
  const adjustedRem = countAdjScored - adjPassed;

  return {
    totalStudents: students.length,
    completedStudents: countAdjScored,
    counted: countOrigScored || students.length,
    originalAvg: Number(originalAvg),
    originalPassPct,
    originalPassed: origPassed,
    origRemCount: originalRem,
    adjustedAvg: Number(adjustedAvg),
    adjustedPassPct,
    adjustedPassed: adjPassed,
    adjustedPassedCount: adjPassed,
    adjustedRemCount: adjustedRem
  };
});

function getGradePredicate(score) {
  const s = Number(score) || 0;
  if (s >= 90) return { pred: 'A', label: 'Sangat Baik', color: 'bg-emerald-50 text-emerald-700 border-emerald-200' };
  if (s >= 80) return { pred: 'B', label: 'Baik', color: 'bg-teal-50 text-teal-700 border-teal-200' };
  if (s >= 70) return { pred: 'C', label: 'Cukup', color: 'bg-blue-50 text-blue-700 border-blue-200' };
  if (s >= 60) return { pred: 'D', label: 'Kurang', color: 'bg-amber-50 text-amber-700 border-amber-200' };
  return { pred: 'E', label: 'Perlu Bimbingan', color: 'bg-rose-50 text-rose-700 border-rose-200' };
}

const pgQuestions = computed(() => activeQuestions.value.filter(q => q.question_type !== 'essay'));
const essayQuestions = computed(() => activeQuestions.value.filter(q => q.question_type === 'essay'));
const manualScoredQuestions = computed(() => activeQuestions.value.filter(q => ['essay', 'short_answer', 'matching'].includes(q.question_type)));
const pgQuestionsCount = computed(() => pgQuestions.value.length);
const essayQuestionsCount = computed(() => essayQuestions.value.length);
const manualScoredQuestionsCount = computed(() => manualScoredQuestions.value.length);
const totalEssayMaxScore = computed(() => essayQuestions.value.reduce((sum, q) => sum + (Number(q.score_weight) || 0), 0));

const pgBiasaQuestions = computed(() => activeQuestions.value.filter(q => q.question_type === 'pg'));
const pgBiasaQuestionsCount = computed(() => pgBiasaQuestions.value.length);

const hasComplexQuestions = computed(() => {
  return activeQuestions.value.some(q => ['pg_complex', 'true_false', 'agree_disagree', 'matching', 'short_answer'].includes(q.question_type));
});

const questionTypeSummary = computed(() => {
  const counts = {
    pg: 0,
    pg_complex: 0,
    true_false: 0,
    agree_disagree: 0,
    matching: 0,
    short_answer: 0,
    essay: 0
  };
  activeQuestions.value.forEach(q => {
    if (counts[q.question_type] !== undefined) {
      counts[q.question_type]++;
    } else {
      counts.pg++;
    }
  });
  return counts;
});

function questionTypeLabel(type) {
  const map = {
    pg: 'PG Biasa',
    pg_complex: 'PG Kompleks',
    true_false: 'Benar/Salah',
    agree_disagree: 'Setuju/Tdk',
    matching: 'Menjodohkan',
    short_answer: 'Isian Singkat',
    essay: 'Uraian'
  };
  return map[type] || 'PG';
}

const showAddQuestionMenu = ref(false);

function addQuestion(type = 'pg') {
  showAddQuestionMenu.value = false;
  const newNum = activeQuestions.value.length + 1;
  let defaultWeight = 1.00;
  if (type === 'essay') defaultWeight = 10.00;
  else if (['pg_complex', 'matching', 'short_answer'].includes(type)) defaultWeight = 2.00;

  activeQuestions.value.push({
    exam_package_id: activeExam.value?.id,
    question_number: newNum,
    question_type: type,
    correct_answer: null,
    score_weight: defaultWeight
  });

  if (activeExam.value) {
    activeExam.value.total_questions = activeQuestions.value.length;
  }
  toast.success(`Butir soal No. ${newNum} (${questionTypeLabel(type)}) berhasil ditambahkan! Silakan klik "Simpan Format & Kunci".`);
}

async function removeQuestion(qNum) {
  if (activeQuestions.value.length <= 1) {
    toast.error('Minimal harus ada 1 butir soal dalam paket ujian.');
    return;
  }
  const isConfirmed = await confirm({
    title: 'Hapus Butir Soal',
    message: `Apakah Anda yakin ingin menghapus butir soal No. ${qNum}? Penomoran soal lainnya akan diurutkan kembali secara otomatis.`,
    type: 'danger',
    confirmText: 'Ya, Hapus Soal',
    cancelText: 'Batal'
  });
  if (!isConfirmed) return;

  activeQuestions.value = activeQuestions.value.filter(q => q.question_number !== qNum);
  // Renumber sequentially
  activeQuestions.value.forEach((q, idx) => {
    q.question_number = idx + 1;
  });
  if (activeExam.value) {
    activeExam.value.total_questions = activeQuestions.value.length;
  }
  toast.info(`Nomor ${qNum} dihapus. Nomor soal diurutkan kembali (Total: ${activeQuestions.value.length} butir).`);
}

function onQuestionTypeChange(q) {
  if (q.question_type === 'essay') {
    q.correct_answer = null;
    if (!q.score_weight || q.score_weight <= 1) q.score_weight = 10.00;
  } else {
    if (!q.score_weight || q.score_weight > 1) q.score_weight = 1.00;
  }
}

function toggleComplexOption(q, opt) {
  let current = (q.correct_answer || '').split(',').map(s => s.trim().toUpperCase()).filter(Boolean);
  if (current.includes(opt)) {
    current = current.filter(x => x !== opt);
  } else {
    current.push(opt);
  }
  current.sort();
  q.correct_answer = current.join(',');
}

function isComplexOptionSelected(q, opt) {
  if (!q.correct_answer) return false;
  const current = q.correct_answer.split(',').map(s => s.trim().toUpperCase());
  return current.includes(opt);
}

function setAllQuestionType(type) {
  activeQuestions.value.forEach(q => {
    q.question_type = type;
    if (type === 'essay') {
      q.correct_answer = null;
      if (!q.score_weight || q.score_weight <= 1) q.score_weight = 10.00;
    } else {
      q.score_weight = 1.00;
    }
  });
}

function applyAkmiPreset() {
  const total = activeQuestions.value.length;
  if (total <= 0) return;

  // Standar AKMI / Asesmen Madrasah:
  // ~45% PG, ~20% PGK, ~10% B/S, ~10% Menjodohkan, ~5% Isian Singkat, ~10% Uraian
  const pgLimit = Math.max(1, Math.round(total * 0.45));
  const pgkLimit = pgLimit + Math.max(1, Math.round(total * 0.20));
  const tfLimit = pgkLimit + Math.max(1, Math.round(total * 0.10));
  const matchLimit = tfLimit + Math.max(1, Math.round(total * 0.10));
  const saLimit = matchLimit + Math.max(1, Math.round(total * 0.05));

  activeQuestions.value.forEach(q => {
    const num = q.question_number;
    if (num <= pgLimit) {
      q.question_type = 'pg';
      q.score_weight = 1.0;
    } else if (num <= pgkLimit) {
      q.question_type = 'pg_complex';
      q.score_weight = 1.0;
    } else if (num <= tfLimit) {
      q.question_type = 'true_false';
      q.score_weight = 1.0;
    } else if (num <= matchLimit) {
      q.question_type = 'matching';
      q.score_weight = 1.0;
    } else if (num <= saLimit && num < total) {
      q.question_type = 'short_answer';
      q.score_weight = 1.0;
    } else {
      q.question_type = 'essay';
      q.score_weight = 10.0;
      q.correct_answer = null;
    }
  });

  toast.success('Format standar AKMI / Asesmen Madrasah berhasil diterapkan!');
}

function setSplitFormat(pgCount, essayCount) {
  activeQuestions.value.forEach(q => {
    if (q.question_number <= pgCount) {
      q.question_type = 'pg';
      q.score_weight = 1.00;
    } else {
      q.question_type = 'essay';
      q.correct_answer = null;
      if (!q.score_weight || q.score_weight <= 1) q.score_weight = 10.00;
    }
  });
}

// Student Answer Modal States & Handlers
const showStudentModal = ref(false);
const selectedStudent = ref(null);
const selectedStudentIndex = ref(0);
const studentInitialSnapshot = ref('');
const savingSingleStudent = ref(false);
const initialStudentsSnapshot = ref('');

function serializeSingleStudentDraft(s) {
  return JSON.stringify({
    ans: s?.student_answers ? { ...s.student_answers } : {},
    str: s?.answer_string || '',
    essay: s?.essay_scores ? { ...s.essay_scores } : {},
    rem: s?.remedial_score
  });
}

function getStudentsDataSnapshot() {
  if (!activeStudents.value || !activeStudents.value.length) return '';
  return JSON.stringify(activeStudents.value.map(s => ({
    id: s.id,
    ans: s.student_answers ? { ...s.student_answers } : {},
    str: s.answer_string || '',
    essay: s.essay_scores ? { ...s.essay_scores } : {},
    rem: s.remedial_score
  })));
}

const initialStudentSnapshotById = computed(() => {
  const map = new Map();
  if (!initialStudentsSnapshot.value) return map;
  try {
    const arr = JSON.parse(initialStudentsSnapshot.value);
    if (Array.isArray(arr)) {
      arr.forEach(item => {
        map.set(item.id, JSON.stringify({
          ans: item.ans || {},
          str: item.str || '',
          essay: item.essay || {},
          rem: item.rem
        }));
      });
    }
  } catch {
    // ignore malformed snapshot
  }
  return map;
});

function isStudentDraftDirty(student) {
  if (!student || !initialStudentsSnapshot.value) return false;
  const baseline = initialStudentSnapshotById.value.get(student.id);
  if (!baseline) return false;
  return serializeSingleStudentDraft(student) !== baseline;
}

function getStudentCorrectionStatus(student) {
  if (isStudentDraftDirty(student)) return 'draft';
  if (isStudentEffectivelyGraded(student)) return 'graded';
  return 'ungraded';
}

function getStudentRowClass(student) {
  if (recentlySavedStudentIds.value.includes(student?.id)) {
    return 'bg-emerald-100/80 ring-1 ring-inset ring-emerald-400 border-l-4 border-l-emerald-500 animate-flash-saved';
  }
  const st = getStudentCorrectionStatus(student);
  if (st === 'draft') {
    return 'bg-amber-50/55 hover:bg-amber-50/90 border-l-4 border-l-amber-400';
  }
  if (st === 'graded') {
    return 'bg-emerald-50/15 hover:bg-emerald-50/45 border-l-4 border-l-emerald-500';
  }
  return 'bg-rose-50/25 hover:bg-rose-50/50 border-l-4 border-l-rose-400';
}

function isQuestionAnsweredForStudent(student, q) {
  if (!student || !q) return false;
  const qNum = String(q.question_number);
  const type = q.question_type;
  if (type === 'short_answer' || type === 'essay') {
    const score = student.essay_scores?.[qNum];
    return score !== undefined && score !== null && score !== '' && !Number.isNaN(Number(score));
  }
  if (type === 'matching') {
    const score = student.essay_scores?.[qNum];
    const hasScore = score !== undefined && score !== null && score !== '' && !Number.isNaN(Number(score));
    const ans = String(student.student_answers?.[qNum] || '').trim();
    return hasScore || ans !== '';
  }
  return String(student.student_answers?.[qNum] || '').trim() !== '';
}

const selectedStudentQuestionProgress = computed(() => {
  const qs = activeQuestions.value || [];
  const total = qs.length;
  if (!selectedStudent.value || total === 0) {
    return { answered: 0, remaining: total, total, percent: 0, isComplete: false };
  }
  let answered = 0;
  qs.forEach(q => {
    if (isQuestionAnsweredForStudent(selectedStudent.value, q)) answered += 1;
  });
  const percent = Math.round((answered / total) * 100);
  return {
    answered,
    remaining: Math.max(0, total - answered),
    total,
    percent,
    isComplete: answered >= total
  };
});

const hasUnsavedTableChanges = computed(() => {
  if (!activeStudents.value.length || !initialStudentsSnapshot.value) return false;
  return getStudentsDataSnapshot() !== initialStudentsSnapshot.value;
});

function hasStudentCorrectionInput(student) {
  if (!student) return false;
  if (String(student.answer_string || '').trim() !== '') return true;
  if (student.student_answers && typeof student.student_answers === 'object') {
    for (const val of Object.values(student.student_answers)) {
      if (val !== null && val !== undefined && String(val).trim() !== '') return true;
    }
  }
  if (student.essay_scores && typeof student.essay_scores === 'object') {
    for (const val of Object.values(student.essay_scores)) {
      if (val !== null && val !== undefined && val !== '' && !Number.isNaN(Number(val))) return true;
    }
  }
  return student.remedial_score !== null && student.remedial_score !== undefined && student.remedial_score !== '';
}

const emptySubmittedStudents = computed(() => {
  return (filteredActiveStudents.value || []).filter(s => s.has_submitted && !hasStudentCorrectionInput(s));
});
const cleaningEmptyStudents = ref(false);

async function cleanEmptySubmittedStudents() {
  const targets = emptySubmittedStudents.value;
  if (!targets.length || !activeExam.value?.id) return;

  const isConfirmed = await confirm({
    title: 'Bersihkan Data Koreksi Kosong',
    message: `Ditemukan ${targets.length} siswa yang berstatus sudah dikoreksi dengan nilai 0 padahal seluruh jawaban & skornya masih kosong. Kembalikan ${targets.length} siswa ini ke status "Belum Dikoreksi"?`,
    type: 'warning',
    confirmText: `Ya, Bersihkan (${targets.length})`,
    cancelText: 'Batal'
  });
  if (!isConfirmed) return;

  cleaningEmptyStudents.value = true;
  try {
    const payload = targets.map(s => ({
      student_id: s.id,
      answers: {},
      essay_scores: {},
      remedial_score: null
    }));
    const res = await api.post(`/teacher/exam-corrections/${activeExam.value.id}/grade`, {
      submissions: payload
    });
    toast.success(res?.message || `${targets.length} siswa kosong berhasil dikembalikan ke status Belum Dikoreksi.`);
    await openExamDetail(activeExam.value.id);
    activeTab.value = 'grading';
  } catch (err) {
    toast.error(err.response?.data?.message || 'Gagal membersihkan data koreksi kosong.');
  } finally {
    cleaningEmptyStudents.value = false;
  }
}

function takeStudentSnapshot(student) {
  if (!student) return '';
  return JSON.stringify({
    answers: student.student_answers ? { ...student.student_answers } : {},
    essay: student.essay_scores ? { ...student.essay_scores } : {},
    rem: student.remedial_score
  });
}

const isCurrentStudentDirty = computed(() => {
  if (!selectedStudent.value || !studentInitialSnapshot.value) return false;
  return takeStudentSnapshot(selectedStudent.value) !== studentInitialSnapshot.value;
});

function openStudentModal(student, idx) {
  const listIdx = displayedGradingStudents.value.findIndex(s => s.id === student.id);
  selectedStudent.value = student;
  selectedStudentIndex.value = listIdx !== -1 ? listIdx : idx;
  if (!student.student_answers) {
    student.student_answers = {};
  }
  if (!student.essay_scores) {
    student.essay_scores = {};
  }
  studentInitialSnapshot.value = takeStudentSnapshot(student);
  showStudentModal.value = true;
}

async function closeStudentModal() {
  if (isCurrentStudentDirty.value) {
    const isSave = await confirm({
      title: 'Simpan Perubahan Jawaban?',
      message: `Jawaban/nilai siswa "${selectedStudent.value?.name}" telah diubah namun belum disimpan ke database. Apakah Anda ingin menyimpannya sekarang?`,
      type: 'warning',
      confirmText: 'Simpan Sekarang',
      cancelText: 'Tutup Tanpa Simpan'
    });
    if (isSave) {
      await saveCurrentStudentCorrection(false);
      return;
    }
  }
  if (selectedStudent.value) {
    syncStudentAnswerString(selectedStudent.value);
  }
  showStudentModal.value = false;
  selectedStudent.value = null;
  selectedStudentIndex.value = -1;
  studentInitialSnapshot.value = '';
}

function prevStudent() {
  if (selectedStudentIndex.value > 0) {
    if (selectedStudent.value) syncStudentAnswerString(selectedStudent.value);
    selectedStudentIndex.value--;
    selectedStudent.value = displayedGradingStudents.value[selectedStudentIndex.value];
    if (!selectedStudent.value.student_answers) selectedStudent.value.student_answers = {};
    if (!selectedStudent.value.essay_scores) selectedStudent.value.essay_scores = {};
    studentInitialSnapshot.value = takeStudentSnapshot(selectedStudent.value);
  }
}

function nextStudent() {
  if (selectedStudentIndex.value < displayedGradingStudents.value.length - 1) {
    if (selectedStudent.value) syncStudentAnswerString(selectedStudent.value);
    selectedStudentIndex.value++;
    selectedStudent.value = displayedGradingStudents.value[selectedStudentIndex.value];
    if (!selectedStudent.value.student_answers) selectedStudent.value.student_answers = {};
    if (!selectedStudent.value.essay_scores) selectedStudent.value.essay_scores = {};
    studentInitialSnapshot.value = takeStudentSnapshot(selectedStudent.value);
  }
}

async function saveCurrentStudentCorrection(andNext = false) {
  if (!selectedStudent.value || !activeExam.value) return;

  const s = selectedStudent.value;
  syncStudentAnswerString(s);

  if (!hasStudentCorrectionInput(s) && !s.has_submitted) {
    toast.warning('Isi minimal 1 jawaban atau skor sebelum menyimpan. Gunakan tombol Berikutnya untuk berpindah siswa.');
    return;
  }

  const nextCandidate = andNext
    ? displayedGradingStudents.value[selectedStudentIndex.value + 1] || null
    : null;
  savingSingleStudent.value = true;

  try {
    const hasAnswersObj = s.student_answers && Object.keys(s.student_answers).length > 0;
    const submission = {
      student_id: s.id,
      answers: hasAnswersObj ? s.student_answers : (s.answer_string || ''),
      essay_scores: s.essay_scores || {},
      remedial_score: (s.remedial_score !== null && s.remedial_score !== undefined && s.remedial_score !== '') ? Number(s.remedial_score) : null
    };

    const res = await api.post(`/teacher/exam-corrections/${activeExam.value.id}/grade`, {
      submissions: [submission]
    });

    const cleanedEmpty = Number(res?.cleaned_empty_count || 0) > 0 || !hasStudentCorrectionInput(s);
    const updatedRows = Array.isArray(res?.data)
      ? res.data
      : (Array.isArray(res?.data?.data) ? res.data.data : []);

    if (cleanedEmpty && updatedRows.length === 0) {
      s.has_submitted = false;
      s.submission_id = null;
      s.correct_pg_count = 0;
      s.wrong_pg_count = 0;
      s.pg_score = 0;
      s.essay_score = 0;
      s.total_score = null;
      s.remedial_score = null;
      s.is_passed = false;
      s.kurikulum_target_score = null;
      s.kurikulum_preview = null;
      toast.info(`Koreksi ${s.name} dikembalikan ke Belum Dikoreksi karena seluruh jawaban kosong.`);
    } else if (updatedRows.length > 0) {
      const updatedSub = updatedRows.find(r => Number(r.student_id) === Number(s.id));
      if (updatedSub) {
        s.correct_pg_count = updatedSub.correct_pg_count;
        s.wrong_pg_count = updatedSub.wrong_pg_count;
        s.pg_score = updatedSub.pg_score;
        s.essay_score = updatedSub.essay_score;
        s.total_score = updatedSub.total_score;
        s.remedial_score = updatedSub.remedial_score;
        s.is_passed = updatedSub.is_passed;
        s.has_submitted = true;
        s.kurikulum_target_score = updatedSub.total_score !== null && updatedSub.total_score !== undefined ? Number(updatedSub.total_score) : null;
        s.kurikulum_preview = null;
      }
      toast.success(`Nilai ${s.name} berhasil disimpan & dihitung!`);
      markStudentsRecentlySaved([s.id]);
    } else {
      s.has_submitted = true;
      toast.success(`Nilai ${s.name} berhasil disimpan & dihitung!`);
      markStudentsRecentlySaved([s.id]);
    }

    studentInitialSnapshot.value = takeStudentSnapshot(s);
    initialStudentsSnapshot.value = getStudentsDataSnapshot();

    if (andNext) {
      const nextIdx = nextCandidate
        ? displayedGradingStudents.value.findIndex(item => item.id === nextCandidate.id)
        : -1;
      if (nextIdx !== -1) {
        selectedStudentIndex.value = nextIdx;
        selectedStudent.value = displayedGradingStudents.value[nextIdx];
        if (!selectedStudent.value.student_answers) selectedStudent.value.student_answers = {};
        if (!selectedStudent.value.essay_scores) selectedStudent.value.essay_scores = {};
        studentInitialSnapshot.value = takeStudentSnapshot(selectedStudent.value);
      } else {
        toast.info('Semua siswa pada daftar ini telah selesai dikoreksi.');
        showStudentModal.value = false;
        selectedStudent.value = null;
        selectedStudentIndex.value = -1;
      }
    } else {
      showStudentModal.value = false;
      selectedStudent.value = null;
      selectedStudentIndex.value = -1;
    }
  } catch (err) {
    toast.error(err.response?.data?.message || 'Gagal menyimpan nilai siswa.');
  } finally {
    savingSingleStudent.value = false;
  }
}

function getStudentAnswer(student, qNum) {
  return student?.student_answers?.[String(qNum)] || '';
}

function setStudentAnswer(student, qNum, val) {
  if (!student.student_answers) student.student_answers = {};
  student.student_answers[String(qNum)] = val;
  syncStudentAnswerString(student);
}

function toggleStudentComplexOption(student, qNum, opt) {
  if (!student.student_answers) student.student_answers = {};
  const currentVal = student.student_answers[String(qNum)] || '';
  let parts = currentVal.split(',').map(s => s.trim().toUpperCase()).filter(Boolean);
  if (parts.includes(opt)) {
    parts = parts.filter(x => x !== opt);
  } else {
    parts.push(opt);
  }
  parts.sort();
  student.student_answers[String(qNum)] = parts.join(',');
  syncStudentAnswerString(student);
}

function isStudentComplexSelected(student, qNum, opt) {
  const val = student?.student_answers?.[String(qNum)] || '';
  return val.split(',').map(s => s.trim().toUpperCase()).includes(opt);
}

function syncStudentAnswerString(student) {
  let str = '';
  const pgList = activeQuestions.value.filter(q => q.question_type === 'pg');
  pgList.forEach(q => {
    const val = student.student_answers?.[String(q.question_number)] || '';
    str += (val.length === 1 ? val : (val ? val[0] : ''));
  });
  student.answer_string = str;
}

function onAnswerStringInput(student) {
  // Strip all whitespace so copy-pasting strings with spaces doesn't shift question alignment!
  const raw = student.answer_string || '';
  const clean = raw.toUpperCase().replace(/\s+/g, '');
  student.answer_string = clean;

  const pgList = activeQuestions.value.filter(q => q.question_type === 'pg');
  if (!student.student_answers) student.student_answers = {};

  for (let i = 0; i < pgList.length; i++) {
    const qNum = String(pgList[i].question_number);
    if (i < clean.length) {
      student.student_answers[qNum] = clean[i];
    } else {
      // If user backspaced/cleared a character, remove single-letter answer for that PG question
      if (student.student_answers[qNum] && student.student_answers[qNum].length === 1) {
        delete student.student_answers[qNum];
      }
    }
  }
}

function fillStudentWithAnswerKeys(student) {
  if (!student) return;
  if (!student.student_answers) student.student_answers = {};
  if (!student.essay_scores) student.essay_scores = {};

  activeQuestions.value.forEach(q => {
    const qNum = String(q.question_number);
    if (['essay', 'short_answer', 'matching'].includes(q.question_type)) {
      student.essay_scores[qNum] = Number(q.score_weight || (q.question_type === 'essay' ? 10 : (q.question_type === 'matching' ? 4 : 2)));
      if (q.question_type === 'matching') {
        student.student_answers[qNum] = q.correct_answer || '';
      }
    } else {
      student.student_answers[qNum] = q.correct_answer || '';
    }
  });

  syncStudentAnswerString(student);
  toast.success(`Semua kunci jawaban berhasil disalin lengkap ke jawaban ${student.name}!`);
}

function getWrongAnswerForQuestion(q) {
  const correct = (q.correct_answer || '').trim();
  const type = q.question_type;

  if (type === 'pg') {
    const letters = ['A', 'B', 'C', 'D', 'E'];
    const wrong = letters.find(l => l !== correct.toUpperCase());
    return wrong || 'B';
  }

  if (type === 'true_false') {
    return correct.toUpperCase() === 'B' ? 'S' : 'B';
  }

  if (type === 'agree_disagree') {
    return correct.toUpperCase() === 'S' ? 'TS' : 'S';
  }

  if (type === 'pg_complex') {
    const letters = ['A', 'B', 'C', 'D', 'E'];
    const correctUpper = correct.toUpperCase();
    const wrong = letters.find(l => !correctUpper.includes(l));
    return wrong || 'E';
  }

  if (type === 'matching') {
    return '1-X';
  }

  if (type === 'short_answer') {
    return '-';
  }

  return 'X';
}

function findBestObjectiveSubset(questions, targetPoints) {
  if (!questions || questions.length === 0) return [];
  if (targetPoints <= 0) return [];

  const totalWeight = questions.reduce((sum, q) => sum + Number(q.score_weight || 1), 0);
  if (targetPoints >= totalWeight) {
    return questions.map((_, i) => i);
  }

  // Multiply weights by 100 to handle decimal weights safely
  const scale = 100;
  const targetScaled = Math.round(targetPoints * scale);
  const totalScaled = Math.round(totalWeight * scale);

  const dp = new Map();
  dp.set(0, []);

  for (let i = 0; i < questions.length; i++) {
    const w = Math.round(Number(questions[i].score_weight || 1) * scale);
    if (w <= 0) continue;
    const entries = Array.from(dp.entries());
    for (const [currW, indices] of entries) {
      const nextW = currW + w;
      if (nextW <= totalScaled && !dp.has(nextW)) {
        dp.set(nextW, [...indices, i]);
      }
    }
  }

  let bestW = -1;
  let minDiff = Infinity;

  for (const [w] of dp.entries()) {
    const diff = Math.abs(w - targetScaled);
    // Prefer w >= targetScaled so the score reaches/passes KKM
    const penalty = w >= targetScaled ? 0 : 0.05;
    if (diff + penalty < minDiff) {
      minDiff = diff + penalty;
      bestW = w;
    }
  }

  return dp.get(bestW) || [];
}

function fillStudentWithKKM(student) {
  if (!student) return;
  if (!student.student_answers) student.student_answers = {};
  if (!student.essay_scores) student.essay_scores = {};

  const kkm = Number(activeExam.value?.kkm ?? 75);
  const questions = activeQuestions.value || [];
  if (questions.length === 0) {
    toast.error('Belum ada butir soal ujian.');
    return;
  }

  const objQuestions = questions.filter(q => q.question_type !== 'essay');
  const essayQuestions = questions.filter(q => q.question_type === 'essay');

  const pgWeight = Number(activeExam.value?.pg_weight ?? 100);
  const essayWeight = Number(activeExam.value?.essay_weight ?? 0);

  const totalObjWeight = objQuestions.reduce((sum, q) => sum + Number(q.score_weight || 1), 0);
  const totalEssayWeight = essayQuestions.reduce((sum, q) => sum + Number(q.score_weight || 10), 0);

  // 1. Calculate best subset for Objective questions
  const targetObjPoints = (kkm / 100) * totalObjWeight;
  const bestSubsetIndices = new Set(findBestObjectiveSubset(objQuestions, targetObjPoints));

  let earnedObjPoints = 0;
  objQuestions.forEach((q, idx) => {
    const qNum = String(q.question_number);
    const weight = Number(q.score_weight || 1);
    if (bestSubsetIndices.has(idx)) {
      if (q.question_type === 'short_answer') {
        student.essay_scores[qNum] = weight;
      }
      student.student_answers[qNum] = q.correct_answer || 'A';
      earnedObjPoints += weight;
    } else {
      if (q.question_type === 'short_answer') {
        student.essay_scores[qNum] = 0;
      }
      student.student_answers[qNum] = getWrongAnswerForQuestion(q);
    }
  });

  const actualPgScore = totalObjWeight > 0 ? (earnedObjPoints / totalObjWeight) * 100 : 100;

  // 2. Adjust Essay scores to balance total blended score to match KKM exactly
  if (essayQuestions.length > 0 && essayWeight > 0) {
    // Formula: (actualPgScore * pgWeight / 100) + (targetEssayScore * essayWeight / 100) = kkm
    const targetEssayScore = (kkm - (actualPgScore * (pgWeight / 100))) / (essayWeight / 100);
    const targetEarnedEssay = Math.max(0, Math.min(totalEssayWeight, (targetEssayScore / 100) * totalEssayWeight));

    let remaining = Math.round(targetEarnedEssay * 100) / 100;
    essayQuestions.forEach((q, i) => {
      const qNum = String(q.question_number);
      const maxScore = Number(q.score_weight || 10);
      if (i === essayQuestions.length - 1) {
        student.essay_scores[qNum] = Math.max(0, Math.min(maxScore, Math.round(remaining * 100) / 100));
      } else {
        const val = Math.max(0, Math.min(maxScore, Math.round((targetEarnedEssay / totalEssayWeight) * maxScore * 100) / 100));
        student.essay_scores[qNum] = val;
        remaining = Math.round((remaining - val) * 100) / 100;
      }
    });
  } else if (essayQuestions.length > 0) {
    // If essayWeight is 0 but essay questions exist, set essay to proportional KKM
    essayQuestions.forEach(q => {
      const qNum = String(q.question_number);
      const maxScore = Number(q.score_weight || 10);
      student.essay_scores[qNum] = Math.round((kkm / 100) * maxScore * 100) / 100;
    });
  }

  syncStudentAnswerString(student);
  toast.success(`Jawaban ${student.name} berhasil diatur pas KKM (${kkm})!`);
}

async function resetStudentCorrection(student) {
  if (!student) return;
  const hasSavedSubmission = !!student.has_submitted || !!student.submission_id;
  const hasDraftAnswers = !!student.answer_string ||
    (student.student_answers && Object.keys(student.student_answers).length > 0) ||
    (student.essay_scores && Object.keys(student.essay_scores).length > 0) ||
    (student.remedial_score !== null && student.remedial_score !== undefined && student.remedial_score !== '');

  if (!hasSavedSubmission && !hasDraftAnswers) {
    toast.info(`Koreksi untuk ${student.name} sudah kosong.`);
    return;
  }

  const isConfirmed = await confirm({
    title: 'Kosongkan Koreksi Siswa',
    message: hasSavedSubmission
      ? `Kosongkan semua hasil koreksi dan nilai untuk "${student.name}"? Data lembar jawaban dan nilai siswa ini akan dihapus dari server.`
      : `Kosongkan draft jawaban untuk "${student.name}"?`,
    type: 'danger',
    confirmText: 'Ya, Kosongkan',
    cancelText: 'Batal'
  });

  if (!isConfirmed) return;

  if (hasSavedSubmission && activeExam.value?.id) {
    try {
      await api.post(`/teacher/exam-corrections/${activeExam.value.id}/reset-student/${student.id}`);
      toast.success(`Koreksi dan nilai ${student.name} berhasil dikosongkan!`);
    } catch (err) {
      toast.error(err.response?.data?.message || 'Gagal mengosongkan koreksi siswa di server.');
      return;
    }
  } else {
    toast.success(`Draft jawaban ${student.name} berhasil dikosongkan!`);
  }

  // Clear local state
  student.has_submitted = false;
  student.submission_id = null;
  student.student_answers = {};
  student.answer_string = '';
  student.essay_scores = {};
  student.correct_pg_count = 0;
  student.wrong_pg_count = 0;
  student.pg_score = 0;
  student.essay_score = 0;
  student.total_score = null;
  student.remedial_score = null;
  student.is_passed = false;
  student.kurikulum_target_score = null;
  student.kurikulum_preview = null;

  if (selectedStudent.value?.id === student.id) {
    studentInitialSnapshot.value = takeStudentSnapshot(student);
  }
  if (hasSavedSubmission && initialStudentsSnapshot.value) {
    try {
      const parsed = JSON.parse(initialStudentsSnapshot.value);
      if (Array.isArray(parsed)) {
        const nextSnap = parsed.map(item => item.id === student.id ? {
          id: student.id,
          ans: {},
          str: '',
          essay: {},
          rem: null
        } : item);
        initialStudentsSnapshot.value = JSON.stringify(nextSnap);
      }
    } catch {
      // ignore
    }
  }
}

async function resetAllCorrections() {
  if (!activeExam.value?.id) return;
  const isConfirmed = await confirm({
    title: 'Reset Semua Koreksi Siswa',
    message: `Apakah Anda yakin ingin mengosongkan/mereset SEMUA hasil koreksi siswa untuk ujian "${activeExam.value.title}"? Semua lembar jawaban dan nilai siswa pada ujian ini akan dihapus dari sistem.`,
    type: 'danger',
    confirmText: 'Ya, Reset Semua',
    cancelText: 'Batal'
  });

  if (!isConfirmed) return;

  try {
    await api.post(`/teacher/exam-corrections/${activeExam.value.id}/reset-all`);
    toast.success('Semua koreksi ujian berhasil dikosongkan!');
    await openExamDetail(activeExam.value.id);
  } catch (err) {
    toast.error(err.response?.data?.message || 'Gagal mereset semua koreksi di server.');
  }
}

function copyQuickKeysToClipboard() {
  if (!quickKeyInput.value) return;
  navigator.clipboard.writeText(quickKeyInput.value).then(() => {
    toast.success('Deretan kunci jawaban PG berhasil disalin ke clipboard!');
  }).catch(() => {
    toast.info('Silakan salin manual dari kotak input.');
  });
}

const examMissingObjectiveKeysCount = computed(() => {
  return (activeQuestions.value || []).filter(q => {
    if (['essay', 'matching', 'short_answer'].includes(q.question_type)) return false;
    return !String(q.correct_answer || '').trim();
  }).length;
});

function applyKurikulumTargetScore(student, rawVal) {
  if (!student || !activeExam.value) return false;
  if (rawVal === '' || rawVal === null || rawVal === undefined) {
    if (!student.has_submitted) {
      student.student_answers = {};
      student.essay_scores = {};
      student.answer_string = '';
    }
    student.kurikulum_preview = null;
    return false;
  }

  const parsed = Number(rawVal);
  if (Number.isNaN(parsed)) return false;
  const clamped = Math.max(0, Math.min(100, parsed));
  if (clamped !== parsed) {
    student.kurikulum_target_score = clamped;
  }

  const res = distributeTargetScoreToStudent(clamped, student, activeExam.value, activeQuestions.value);
  student.student_answers = res.student_answers;
  student.essay_scores = res.essay_scores;
  syncStudentAnswerString(student);

  // Bila sebelumnya ada nilai remedial lebih kecil dari total baru yang sudah tuntas, selaraskan
  const kkmVal = Number(activeExam.value?.kkm || 75);
  if (res.preview.totalScore >= kkmVal && (student.remedial_score === null || student.remedial_score < res.preview.totalScore)) {
    student.remedial_score = student.has_submitted ? res.preview.totalScore : null;
  }

  student.kurikulum_preview = res.preview;
  return true;
}

function onKurikulumTargetInput(student) {
  applyKurikulumTargetScore(student, student.kurikulum_target_score);
}

function focusAdjacentKurikulumTarget(idx, delta) {
  const inputs = document.querySelectorAll('.kurikulum-target-input');
  const target = inputs[idx + delta];
  if (target) {
    target.focus();
    target.select();
  }
}

function onKurikulumTargetPaste(event, startIdx) {
  const text = event.clipboardData?.getData('text') || '';
  const tokens = text
    .split(/[\r\n\t,;]+/)
    .map(t => t.trim().replace(',', '.'))
    .filter(t => t !== '');
  if (tokens.length <= 1) return;

  event.preventDefault();
  let applied = 0;
  const list = displayedGradingStudents.value || [];
  for (let i = 0; i < tokens.length && (startIdx + i) < list.length; i++) {
    const num = Number(tokens[i]);
    if (!Number.isNaN(num)) {
      const stu = list[startIdx + i];
      stu.kurikulum_target_score = Math.max(0, Math.min(100, num));
      applyKurikulumTargetScore(stu, stu.kurikulum_target_score);
      applied++;
    }
  }
  if (applied > 0) {
    toast.success(`${applied} nilai siswa otomatis dipetakan ke seluruh butir soal!`);
  }
}

async function fillUngradedWithTargetKkm() {
  const kkm = Number(activeExam.value?.kkm || 75);
  const targets = (displayedGradingStudents.value || []).filter(s => !isStudentEffectivelyGraded(s));
  if (!targets.length) {
    toast.info('Semua siswa pada tampilan ini sudah terkoreksi.');
    return;
  }

  const ok = await confirm({
    title: 'Isi Nilai KKM Otomatis (Kurikulum)',
    message: `Otomatis mengisi nilai ${kkm} (serta menyusun jawaban PG, kompleks & skor uraiannya) untuk ${targets.length} siswa yang masih Belum Dikoreksi? Anda tetap bisa meninjau sebelum menekan Simpan.`,
    type: 'info',
    confirmText: `Ya, Isi ${targets.length} Siswa`,
    cancelText: 'Batal'
  });
  if (!ok) return;

  targets.forEach(s => {
    s.kurikulum_target_score = kkm;
    applyKurikulumTargetScore(s, kkm);
  });
  toast.success(`${targets.length} siswa berhasil diisi target KKM (${kkm}). Klik "Simpan & Hitung Koreksi" untuk menyimpan ke database.`);
}

onMounted(async () => {
  await Promise.all([fetchExams(), fetchMeta()]);
  const targetExamId = Number(route.query.exam_id || 0);
  if (targetExamId > 0) {
    await openExamDetail(targetExamId, { initialTab: 'grading' });
  }
});

async function fetchMeta() {
  try {
    const res = await api.get('/teacher/exam-corrections/options');
    const optData = res?.data || res || {};
    classes.value = optData.classes || [];
    subjects.value = optData.subjects || [];
    activeAcademicYear.value = optData.active_academic_year || null;
    lockedExamTypes.value = Array.isArray(optData.locked_exam_types) ? optData.locked_exam_types : [];
    activeExamType.value = optData.active_exam_type || '';

    if (optData.settings) {
      examCorrectionSettings.value = optData.settings;
      examForm.pg_weight = optData.settings.default_pg_weight ?? 70;
      examForm.essay_weight = optData.settings.default_essay_weight ?? 30;
      onExamSubjectChange();
    }
  } catch (err) {
    console.error('Failed to load exam correction options:', err);
    try {
      const [clsRes, sbjRes] = await Promise.all([
        api.get('/teacher/classes'),
        api.get('/teacher/grade-options')
      ]);
      const gData = sbjRes?.data || sbjRes || {};
      const cData = clsRes?.data || clsRes || [];
      classes.value = gData.classes || cData.classes || (Array.isArray(cData) ? cData : []);
      subjects.value = gData.subjects || [];
    } catch (fallbackErr) {
      console.error(fallbackErr);
    }
  }
}

async function fetchExams() {
  loading.value = true;
  try {
    const res = await api.get('/teacher/exam-corrections', {
      params: {
        sort_by: sortBy.value
      }
    });
    exams.value = res.data?.data?.data || res.data?.data || [];
  } catch (err) {
    toast.error('Gagal memuat daftar ujian.');
  } finally {
    loading.value = false;
  }
}

// Tarik dari Bank Soal Global & Pecah Paket Global per Rombel
const showPullGlobalModal = ref(false);
const loadingGlobalBank = ref(false);
const globalBankList = ref([]);
const pullGlobalSearch = ref('');
const pullClassSelections = reactive({});
const pullingPackageId = ref(null);

const filteredGlobalBankList = computed(() => {
  const q = pullGlobalSearch.value.trim().toLowerCase();
  if (!q) return globalBankList.value;
  return globalBankList.value.filter(pkg =>
    String(pkg.title || '').toLowerCase().includes(q) ||
    String(pkg.subject?.name || '').toLowerCase().includes(q) ||
    String(pkg.target_grade || '').toLowerCase().includes(q)
  );
});

async function openPullGlobalModal() {
  showPullGlobalModal.value = true;
  loadingGlobalBank.value = true;
  try {
    const res = await api.get('/teacher/exam-corrections/global-bank-packages');
    const d = res.data || res;
    globalBankList.value = d.data || [];
    globalBankList.value.forEach(pkg => {
      if (!pullClassSelections[pkg.id]) {
        const clsList = pkg.grade_classes || [];
        pullClassSelections[pkg.id] = clsList.map(c => c.id);
      }
    });
  } catch (err) {
    toast.error(err.response?.data?.message || 'Gagal memuat Bank Soal Global.');
  } finally {
    loadingGlobalBank.value = false;
  }
}

function togglePullClassSelection(pkgId, classId) {
  const cur = pullClassSelections[pkgId] || [];
  if (cur.includes(classId)) {
    pullClassSelections[pkgId] = cur.filter(id => id !== classId);
  } else {
    pullClassSelections[pkgId] = [...cur, classId];
  }
}

async function pullGlobalPackage(pkg) {
  const classIds = pullClassSelections[pkg.id] || [];
  if (classIds.length === 0) {
    toast.error('Pilih minimal satu kelas tujuan.');
    return;
  }
  pullingPackageId.value = pkg.id;
  try {
    const res = await api.post('/teacher/exam-corrections/clone-from-bank', {
      source_package_id: pkg.id,
      class_room_ids: classIds
    });
    const d = res.data || res;
    toast.success(d.message || 'Paket Bank Soal berhasil ditarik ke Menu Koreksi!');
    await Promise.all([fetchExams(), openPullGlobalModal()]);
  } catch (err) {
    toast.error(err.response?.data?.message || 'Gagal menarik paket dari Bank Soal.');
  } finally {
    pullingPackageId.value = null;
  }
}

const showSplitGlobalModal = ref(false);
const splitTargetExam = ref(null);
const splitGlobalClassIds = ref([]);
const splittingGlobal = ref(false);

const splitTargetClasses = computed(() => {
  if (!splitTargetExam.value?.target_grade) return [];
  const grade = String(splitTargetExam.value.target_grade);
  const all = (classes.value || []).filter(c => String(c.grade_level) === grade);
  const regular = all.filter(c => {
    const raw = String(c.name || '').trim();
    const clean = raw.replace(/^(kelas|kls)\s*/i, '').trim().toLowerCase();
    const lower = raw.toLowerCase();
    return !['7', '8', '9'].includes(clean) && !lower.includes('lokal') && !lower.startsWith('l-') && !lower.startsWith('lok-');
  });
  return regular.length > 0 ? regular : all;
});

function openSplitGlobalModal(exam) {
  splitTargetExam.value = exam;
  splitGlobalClassIds.value = splitTargetClasses.value.map(c => c.id);
  showSplitGlobalModal.value = true;
}

async function submitSplitGlobalExam() {
  if (!splitTargetExam.value || splitGlobalClassIds.value.length === 0) return;
  splittingGlobal.value = true;
  try {
    const res = await api.post(`/teacher/exam-corrections/${splitTargetExam.value.id}/split-by-class`, {
      class_room_ids: splitGlobalClassIds.value,
      hide_master_from_correction: true
    });
    const d = res.data || res;
    toast.success(d.message || 'Paket Global berhasil dipecah per kelas!');
    showSplitGlobalModal.value = false;
    await fetchExams();
  } catch (err) {
    toast.error(err.response?.data?.message || 'Gagal memecah paket global.');
  } finally {
    splittingGlobal.value = false;
  }
}

const baseFilteredExams = computed(() => {
  return exams.value.filter(e => {
    if (!doesExamMatchClassFilter(e, filterClass.value)) return false;
    if (filterSubject.value !== '' && filterSubject.value !== null && filterSubject.value !== undefined) {
      if (String(e.subject_id) !== String(filterSubject.value)) return false;
    }

    const t = String(e.exam_type || '').toLowerCase();
    if (activeExamTypeTab.value === 'sts' && t !== 'sts' && t !== 'asts') return false;
    if (activeExamTypeTab.value === 'sas' && t !== 'sas' && t !== 'asas') return false;
    if (activeExamTypeTab.value === 'other' && ['sts', 'asts', 'sas', 'asas'].includes(t)) return false;

    if (filterType.value && e.exam_type !== filterType.value) return false;
    if (searchQuery.value && !e.title?.toLowerCase().includes(searchQuery.value.toLowerCase())) return false;
    return true;
  });
});

const correctionStatusFilter = ref('all'); // 'all' | 'empty' | 'partial' | 'done'

function getExamCorrectionState(exam) {
  const submitted = Number(exam?.submissions_count ?? 0) || 0;
  const expected = Number(exam?.expected_students_count ?? 0) || 0;
  const counterCompact = expected > 0 ? `${submitted}/${expected}` : `${submitted}`;
  const percent = expected > 0
    ? Math.min(100, Math.round((submitted / expected) * 100))
    : (submitted > 0 ? 100 : 0);

  if (submitted <= 0) {
    return {
      status: 'empty',
      submitted,
      expected,
      percent: 0,
      counterCompact,
      label: expected > 0 ? `Belum Dikoreksi (${submitted}/${expected})` : 'Belum Dikoreksi (0)',
      tableLabel: expected > 0 ? `Belum (${submitted}/${expected})` : '0 Siswa',
      topBarClass: 'bg-gradient-to-r from-rose-500 to-red-600',
      cardBorderClass: 'border-rose-200/90 hover:border-rose-400',
      badgeClass: 'bg-rose-50 text-rose-700 border-rose-200',
      dotClass: 'bg-rose-500',
      textClass: 'text-rose-700',
      barClass: 'bg-rose-400',
    };
  }

  if (expected > 0 && submitted < expected) {
    return {
      status: 'partial',
      submitted,
      expected,
      percent,
      counterCompact,
      label: `Proses (${submitted}/${expected} Siswa)`,
      tableLabel: `Proses (${submitted}/${expected})`,
      topBarClass: 'bg-gradient-to-r from-amber-400 to-orange-500',
      cardBorderClass: 'border-amber-200/90 hover:border-amber-400',
      badgeClass: 'bg-amber-50 text-amber-800 border-amber-200',
      dotClass: 'bg-amber-500',
      textClass: 'text-amber-700',
      barClass: 'bg-amber-500',
    };
  }

  return {
    status: 'done',
    submitted,
    expected,
    percent: 100,
    counterCompact,
    label: expected > 0 ? `Selesai (${submitted}/${expected} Siswa)` : `Selesai (${submitted} Siswa)`,
    tableLabel: expected > 0 ? `Selesai (${submitted}/${expected})` : `${submitted} Siswa`,
    topBarClass: 'bg-gradient-to-r from-emerald-500 to-teal-600',
    cardBorderClass: 'border-emerald-200/90 hover:border-emerald-400',
    badgeClass: 'bg-emerald-50 text-emerald-800 border-emerald-200',
    dotClass: 'bg-emerald-500',
    textClass: 'text-emerald-700',
    barClass: 'bg-emerald-500',
  };
}

const correctionStatusCounts = computed(() => {
  const counts = { total: baseFilteredExams.value.length, empty: 0, partial: 0, done: 0 };
  baseFilteredExams.value.forEach(e => {
    const st = getExamCorrectionState(e).status;
    counts[st] += 1;
  });
  return counts;
});

const filteredExams = computed(() => {
  const list = baseFilteredExams.value.filter(e => {
    if (correctionStatusFilter.value === 'all') return true;
    return getExamCorrectionState(e).status === correctionStatusFilter.value;
  });

  // Client-side sorting guarantee
  return [...list].sort((a, b) => {
    if (sortBy.value === 'newest') {
      const dateA = new Date(a.created_at || 0).getTime();
      const dateB = new Date(b.created_at || 0).getTime();
      return dateB - dateA || (b.id - a.id);
    } else if (sortBy.value === 'class') {
      const gradeA = Number(a.class_room?.grade_level || 0);
      const gradeB = Number(b.class_room?.grade_level || 0);
      if (gradeA !== gradeB) return gradeA - gradeB;
      const nameA = String(a.class_room?.name || '');
      const nameB = String(b.class_room?.name || '');
      return nameA.localeCompare(nameB, undefined, { numeric: true });
    } else {
      // 'oldest' (default: input terlama ke terbaru)
      const dateA = new Date(a.created_at || 0).getTime();
      const dateB = new Date(b.created_at || 0).getTime();
      return dateA - dateB || (a.id - b.id);
    }
  });
});

function selectClassTab(tab) {
  filterClass.value = tab.id;
  // Jika tab kelas tertentu dipilih tapi terhalang filter mapel/pencarian yang menghasilkan 0, otomatis bersihkan sub-filter
  if (tab.id !== '') {
    const hasMatchingExamsWithCurrentFilters = exams.value.some(e => {
      if (!doesExamMatchClassFilter(e, tab.id)) return false;
      if (filterSubject.value && String(e.subject_id) !== String(filterSubject.value)) return false;
      const t = String(e.exam_type || '').toLowerCase();
      if (activeExamTypeTab.value === 'sts' && t !== 'sts' && t !== 'asts') return false;
      if (activeExamTypeTab.value === 'sas' && t !== 'sas' && t !== 'asas') return false;
      if (activeExamTypeTab.value === 'other' && ['sts', 'asts', 'sas', 'asas'].includes(t)) return false;
      if (filterType.value && e.exam_type !== filterType.value) return false;
      if (searchQuery.value && !e.title?.toLowerCase().includes(searchQuery.value.toLowerCase())) return false;
      return true;
    });

    // Jika filter subyektif (mapel / jenis ujian / search) menghalangi data kelas ini tampil, reset sub-filter
    if (!hasMatchingExamsWithCurrentFilters) {
      filterSubject.value = '';
      filterType.value = '';
      searchQuery.value = '';
    }
  }
}

function resetFilters() {
  activeExamTypeTab.value = 'all';
  correctionStatusFilter.value = 'all';
  filterClass.value = '';
  filterSubject.value = '';
  filterType.value = '';
  searchQuery.value = '';
}

const overallAvgScore = computed(() => {
  if (!exams.value.length) return '0.0';
  const valid = exams.value.filter(e => e.avg_score > 0);
  if (!valid.length) return '0.0';
  const sum = valid.reduce((acc, e) => acc + Number(e.avg_score), 0);
  return (sum / valid.length).toFixed(1);
});

const totalPassedStudents = computed(() => {
  return exams.value.reduce((acc, e) => acc + (Number(e.passed_count) || 0), 0);
});

const totalRemedialStudents = computed(() => {
  return exams.value.reduce((acc, e) => {
    const totalSub = Number(e.submissions_count) || 0;
    const passed = Number(e.passed_count) || 0;
    return acc + Math.max(0, totalSub - passed);
  }, 0);
});

function examTypeLabel(type) {
  const map = {
    uh: 'Penilaian Harian (UH)',
    sts: 'ASTS',
    sas: 'ASAS',
    asts: 'ASTS',
    asas: 'ASAS',
    pat: 'PAT',
    am: 'Asesmen Madrasah',
    quiz: 'Kuis'
  };
  return map[type] || type?.toUpperCase() || '-';
}

function onExamSubjectChange() {
  const found = subjects.value.find(s => s.id == examForm.subject_id);
  examForm.kkm = getSubjectKkmForSelectedClass(found);
}

function openCreateModal() {
  editingExamId.value = null;
  weightMode.value = 'auto';
  useCustomEssayScores.value = false;
  essayCustomScores.value = [];
  examForm.title = '';
  const classWithStudents = classes.value.find(c => (c.students_count || 0) > 0) || classes.value[0];
  examForm.class_room_id = classWithStudents?.id || '';
  const firstSubj = subjects.value[0];
  examForm.subject_id = firstSubj?.id || '';
  examForm.exam_type = getDefaultUnlockedCorrectionType();
  examForm.semester = 'ganjil';
  examForm.pg_count = 20;
  examForm.pg_point = 1;
  examForm.pg_complex_count = 0;
  examForm.pg_complex_point = 2;
  examForm.true_false_count = 0;
  examForm.true_false_point = 1;
  examForm.agree_disagree_count = 0;
  examForm.agree_disagree_point = 1;
  examForm.matching_count = 0;
  examForm.matching_point = 2;
  examForm.short_answer_count = 0;
  examForm.short_answer_point = 2;
  examForm.essay_count = 0;
  examForm.essay_point = 10;
  examForm.total_questions = 20;
  examForm.kkm = firstSubj?.passing_grade ? Number(firstSubj.passing_grade) : 75;
  examForm.pg_weight = 100;
  examForm.essay_weight = 0;
  examForm.quick_keys = '';
  resetCorrectionTypeOrder();
  onExamSubjectChange();
  syncAutoWeights();
  showCreateModal.value = true;
}

async function openEditExam(exam) {
  if (!exam) return;
  editingExamId.value = exam.id;
  examForm.title = exam.title || '';
  examForm.class_room_id = exam.class_room_id || '';
  examForm.subject_id = exam.subject_id || '';
  examForm.exam_type = exam.exam_type || 'uh';
  examForm.semester = exam.semester || 'ganjil';
  examForm.kkm = exam.kkm !== undefined && exam.kkm !== null ? Number(exam.kkm) : 75;
  examForm.pg_weight = exam.pg_weight !== undefined && exam.pg_weight !== null ? Number(exam.pg_weight) : 70;
  examForm.essay_weight = exam.essay_weight !== undefined && exam.essay_weight !== null ? Number(exam.essay_weight) : 30;
  examForm.total_questions = exam.total_questions || 0;
  examForm.description = exam.description || '';
  examForm.status = exam.status || 'draft';

  // Default counts
  examForm.pg_count = 0;
  examForm.pg_complex_count = 0;
  examForm.true_false_count = 0;
  examForm.agree_disagree_count = 0;
  examForm.matching_count = 0;
  examForm.short_answer_count = 0;
  examForm.essay_count = 0;

  // Jika paket ujian memiliki daftar questions yang sudah dimuat
  if (Array.isArray(exam.questions) && exam.questions.length > 0) {
    populateExamFormCountsFromQuestions(exam.questions);
  } else if (activeExam.value && activeExam.value.id === exam.id && activeQuestions.value.length > 0) {
    populateExamFormCountsFromQuestions(activeQuestions.value);
  } else {
    // Ambil detail soal dari server secara cepat untuk mengetahui komposisi tipe soal
    try {
      const res = await api.get(`/teacher/exam-corrections/${exam.id}`);
      const qs = res?.data?.questions || res?.questions || [];
      populateExamFormCountsFromQuestions(qs);
    } catch (e) {
      console.warn('Gagal memuat komposisi soal untuk modal edit:', e);
    }
  }

  const { obj, total } = totalPointsSummary.value;
  if (total > 0) {
    const autoPg = Math.round((obj / total) * 10000) / 100;
    weightMode.value = Math.abs(Number(examForm.pg_weight) - autoPg) < 0.05 ? 'auto' : 'manual';
  } else {
    weightMode.value = 'manual';
  }

  showCreateModal.value = true;
}

function populateExamFormCountsFromQuestions(questions) {
  if (!Array.isArray(questions)) return;
  let pg = 0, pgc = 0, tf = 0, ad = 0, m = 0, sa = 0, es = 0;
  let pgPt = 1, pgcPt = 2, tfPt = 1, adPt = 1, mPt = 2, saPt = 2, esPt = 10;
  const esWeights = [];

  questions.forEach(q => {
    const t = q.question_type;
    const w = Number(q.score_weight) || 1;
    if (t === 'pg') { pg++; pgPt = w; }
    else if (t === 'pg_complex') { pgc++; pgcPt = w; }
    else if (t === 'true_false') { tf++; tfPt = w; }
    else if (t === 'agree_disagree') { ad++; adPt = w; }
    else if (t === 'matching') { m++; mPt = w; }
    else if (t === 'short_answer') { sa++; saPt = w; }
    else if (t === 'essay') { es++; esPt = w; esWeights.push(w); }
  });

  if (esWeights.length > 0) {
    const sum = esWeights.reduce((acc, v) => acc + v, 0);
    esPt = Math.round((sum / esWeights.length) * 100) / 100;
    const hasVarying = esWeights.some(w => Math.abs(w - esWeights[0]) > 0.01);
    useCustomEssayScores.value = hasVarying;
    essayCustomScores.value = hasVarying ? esWeights : [];
  } else {
    useCustomEssayScores.value = false;
    essayCustomScores.value = [];
  }

  examForm.pg_count = pg;
  examForm.pg_point = pgPt;
  examForm.pg_complex_count = pgc;
  examForm.pg_complex_point = pgcPt;
  examForm.true_false_count = tf;
  examForm.true_false_point = tfPt;
  examForm.agree_disagree_count = ad;
  examForm.agree_disagree_point = adPt;
  examForm.matching_count = m;
  examForm.matching_point = mPt;
  examForm.short_answer_count = sa;
  examForm.short_answer_point = saPt;
  examForm.essay_count = es;
  examForm.essay_point = esPt;
}

async function handleExamFormSubmit() {
  if (isEditingExam.value) {
    await updateExam();
  } else {
    await createExam();
  }
}

async function createExam() {
  creatingExam.value = true;
  try {
    const payload = {
      ...examForm,
      type_order: correctionTypes.value.map(ct => ct.key)
    };
    if (useCustomEssayScores.value && (Number(examForm.essay_count) || 0) > 0) {
      payload.essay_scores_per_item = essayCustomScores.value
        .slice(0, Number(examForm.essay_count) || 0)
        .map(v => Math.max(0.01, Number(v) || 1));
    }
    const res = await api.post('/teacher/exam-corrections', payload);
    toast.success('Paket ujian berhasil dibuat!');
    showCreateModal.value = false;
    await fetchExams();
    const createdId = res?.data?.id || res?.id;
    if (createdId) {
      openExamDetail(createdId);
    }
  } catch (err) {
    toast.error(err.response?.data?.message || 'Gagal membuat ujian.');
  } finally {
    creatingExam.value = false;
  }
}

async function updateExam() {
  if (!editingExamId.value) return;
  creatingExam.value = true;
  try {
    const payload = {
      title: examForm.title,
      class_room_id: examForm.class_room_id,
      subject_id: examForm.subject_id,
      exam_type: examForm.exam_type,
      semester: examForm.semester,
      kkm: examForm.kkm,
      pg_weight: examForm.pg_weight,
      essay_weight: examForm.essay_weight,
      description: examForm.description,
      status: examForm.status
    };
    await api.put(`/teacher/exam-corrections/${editingExamId.value}`, payload);
    toast.success('Informasi paket ujian berhasil diperbarui!');
    showCreateModal.value = false;
    const currentEditingId = editingExamId.value;
    editingExamId.value = null;
    await fetchExams();
    if (activeExam.value && activeExam.value.id === currentEditingId) {
      await openExamDetail(activeExam.value.id);
    }
  } catch (err) {
    toast.error(err.response?.data?.message || 'Gagal memperbarui paket ujian.');
  } finally {
    creatingExam.value = false;
  }
}

async function openExamDetail(id, opts = {}) {
  const targetExam = exams.value.find(e => e.id == id);
  if (targetExam && !isKurikulumQuickMode.value && isExamTypeLocked(targetExam.exam_type)) {
    toast.warning(`Koreksi untuk jenis ujian ${examTypeLabel(targetExam.exam_type)} sedang dikunci oleh Kurikulum.`);
    return;
  }
  loading.value = true;
  selectedStudentRombel.value = 'all';
  studentSearchQuery.value = '';
  studentCorrectionFilter.value = 'all';
  try {
    const res = await api.get(`/teacher/exam-corrections/${id}`);
    const data = res?.data || res || {};
    activeExam.value = data.exam;
    if (activeExam.value && !activeExam.value.academic_year && activeAcademicYear.value) {
      activeExam.value.academic_year = activeAcademicYear.value;
    }
    activeQuestions.value = data.questions || [];
    schoolProfile.value = data.school_profile || null;

    // Map students and construct their answer strings and essay scores
    activeStudents.value = (data.students || []).map(s => {
      const rawAnswers = (s.student_answers && typeof s.student_answers === 'object') ? { ...s.student_answers } : {};

      // Build answer_string strictly from single-choice PG Biasa questions
      let str = '';
      const pgList = (data.questions || []).filter(q => q.question_type === 'pg');
      pgList.forEach(q => {
        const val = rawAnswers[String(q.question_number)] || '';
        str += (val.length === 1 ? val : '');
      });

      const rawEssay = (s.essay_scores && typeof s.essay_scores === 'object') ? s.essay_scores : {};
      const essayScoresMap = {};
      Object.keys(rawEssay).forEach(k => {
        essayScoresMap[k] = Number(rawEssay[k]);
      });

      const rawInitial = (s.total_score !== null && s.total_score !== undefined) ? Number(s.total_score) : null;
      let remScore = (s.remedial_score !== null && s.remedial_score !== undefined) ? Number(s.remedial_score) : null;

      // Jika nilai asli ujian sudah tuntas (>= KKM) dan remScore kosong atau remScore lebih kecil dari nilai aslinya, sinkronkan ke nilai asli
      if (rawInitial !== null && rawInitial >= Number(activeExam.value?.kkm || 75)) {
        if (remScore === null || remScore < rawInitial) {
          remScore = rawInitial;
        }
      }

      return {
        ...s,
        remedial_score: remScore,
        student_answers: rawAnswers,
        answer_string: str,
        essay_scores: essayScoresMap,
        kurikulum_target_score: s.has_submitted && rawInitial !== null ? rawInitial : null,
        kurikulum_preview: null
      };
    });

    // Populate quickKeyInput ONLY from single-letter PG Biasa questions
    let keysStr = '';
    activeQuestions.value.forEach(q => {
      if (q.question_type === 'pg') {
        keysStr += q.correct_answer || '';
      }
    });
    quickKeyInput.value = keysStr;

    initialStudentsSnapshot.value = getStudentsDataSnapshot();

    // Auto-check weight sync on key save if packet currently follows point-based ratio
    const { totalPoints, autoPgPct } = activeQuestionsPointSummary.value;
    autoSyncWeightsOnKeySave.value = totalPoints > 0 && Math.abs(Number(activeExam.value?.pg_weight ?? 0) - autoPgPct) < 0.5;

    activeTab.value = opts.initialTab || 'keys';
  } catch (err) {
    toast.error(err.response?.data?.message || 'Gagal memuat detail ujian.');
  } finally {
    loading.value = false;
  }
}

function closeExamDetail() {
  if (isFromKurikulumMonitoring.value) {
    router.push('/admin/exam-corrections');
    return;
  }
  activeExam.value = null;
  fetchExams();
}

function onQuickKeyInput(e) {
  quickKeyInput.value = e.target.value.toUpperCase();
}

function applyQuickKeys() {
  const clean = quickKeyInput.value.toUpperCase().replace(/[^A-D]/g, '');
  quickKeyInput.value = clean;
  let keyIdx = 0;
  for (let i = 0; i < activeQuestions.value.length; i++) {
    if (activeQuestions.value[i].question_type === 'pg') {
      if (keyIdx < clean.length) {
        activeQuestions.value[i].correct_answer = clean[keyIdx];
        keyIdx++;
      }
    }
  }
  toast.success(`Kunci jawaban (${clean.length} butir) berhasil dipetakan ke butir soal PG Biasa!`);
}

async function saveAnswerKeys() {
  savingKeys.value = true;
  try {
    await api.post(`/teacher/exam-corrections/${activeExam.value.id}/keys`, {
      questions: activeQuestions.value,
      sync_weights_from_questions: autoSyncWeightsOnKeySave.value
    });
    toast.success('Kunci jawaban & format tipe soal berhasil disimpan!');
    await openExamDetail(activeExam.value.id);
  } catch (err) {
    toast.error(err.response?.data?.message || 'Gagal menyimpan kunci jawaban.');
  } finally {
    savingKeys.value = false;
  }
}

async function submitAllGrades() {
  const dirtyIds = activeStudents.value
    .filter(s => isStudentDraftDirty(s) && hasStudentCorrectionInput(s))
    .map(s => s.id);

  // Dalam mode Kurikulum, kirim hanya baris siswa yang memang diubah/diisi oleh Kurikulum (anti-timpa data guru lain).
  // Dalam mode guru normal, kirim siswa yang punya input atau sudah tersimpan (skip yang masih kosong total).
  const targetStudents = isKurikulumQuickMode.value
    ? activeStudents.value.filter(s => isStudentDraftDirty(s))
    : activeStudents.value.filter(s => hasStudentCorrectionInput(s) || s.has_submitted);

  if (targetStudents.length === 0) {
    toast.info(
      isKurikulumQuickMode.value
        ? 'Tidak ada perubahan nilai baru untuk disimpan.'
        : 'Belum ada jawaban atau skor siswa yang diisi untuk dikoreksi.'
    );
    return;
  }

  gradingProcessing.value = true;
  try {
    const submissionsPayload = targetStudents.map(s => {
      const hasAnswersObj = s.student_answers && Object.keys(s.student_answers).length > 0;
      return {
        student_id: s.id,
        answers: hasAnswersObj ? s.student_answers : (s.answer_string || ''),
        essay_scores: s.essay_scores || {},
        remedial_score: (s.remedial_score !== null && s.remedial_score !== undefined && s.remedial_score !== '') ? Number(s.remedial_score) : null
      };
    });

    const res = await api.post(`/teacher/exam-corrections/${activeExam.value.id}/grade`, {
      submissions: submissionsPayload
    });

    toast.success(res?.message || res?.data?.message || 'Koreksi instan berhasil diproses!');
    await openExamDetail(activeExam.value.id, { initialTab: 'grading' });
    markStudentsRecentlySaved(
      dirtyIds.length > 0
        ? dirtyIds
        : activeStudents.value.filter(s => s.has_submitted && hasStudentCorrectionInput(s)).map(s => s.id)
    );
  } catch (err) {
    toast.error(err.response?.data?.message || 'Gagal memproses koreksi.');
  } finally {
    gradingProcessing.value = false;
  }
}

async function fetchAnalysis() {
  activeTab.value = 'analysis';
  try {
    const res = await api.get(`/teacher/exam-corrections/${activeExam.value.id}/analysis`);
    analysisData.value = res?.data || res;
  } catch (err) {
    toast.error('Gagal memuat data analisis butir soal.');
  }
}

async function syncToGrades() {
  syncingGrades.value = true;
  try {
    const res = await api.post(`/teacher/exam-corrections/${activeExam.value.id}/sync-grades`);
    toast.success(res?.message || res?.data?.message || 'Nilai berhasil disinkronkan ke Buku Nilai!');
  } catch (err) {
    toast.error(err.response?.data?.message || 'Gagal menyinkronkan nilai.');
  } finally {
    syncingGrades.value = false;
  }
}

const syncingAsts = ref(false);

async function syncToAstsReport() {
  if (!activeExam.value) return;
  syncingAsts.value = true;
  try {
    const res = await api.post(`/teacher/exam-corrections/${activeExam.value.id}/sync-to-asts`, {
      semester: activeExam.value.semester || 'ganjil',
      academic_year_id: activeExam.value.academic_year_id,
    });
    toast.success(res?.message || res?.data?.message || 'Nilai koreksi jadi berhasil disetorkan ke Rapor ASTS!');
  } catch (err) {
    toast.error(err.response?.data?.message || 'Gagal menyetorkan nilai ke Rapor ASTS.');
  } finally {
    syncingAsts.value = false;
  }
}


function applyBoostToKKM() {
  if (!activeExam.value) return;
  const kkm = Number(activeExam.value.kkm) || 75;
  let boostedCount = 0;
  let preservedCount = 0;

  filteredActiveStudents.value.forEach(s => {
    // Lewati siswa yang belum mengikuti ujian sama sekali
    if (!s.has_submitted && s.total_score === null) return;

    const raw = Number(s.total_score || 0);
    if (raw < kkm) {
      // HANYA siswa yang nilainya belum mencapai KKM yang didongkrak
      s.remedial_score = kkm;
      boostedCount++;
    } else {
      // Siswa yang SUDAH >= KKM TETAP mempertahankan nilai aslinya yang tinggi!
      s.remedial_score = Math.max(raw, Number(s.remedial_score || raw));
      preservedCount++;
    }
  });

  if (boostedCount > 0) {
    toast.success(`${boostedCount} siswa di bawah KKM berhasil didongkrak ke KKM (${kkm}). ${preservedCount} siswa yang tuntas tetap mempertahankan nilai aslinya.`);
  } else {
    toast.info(`Semua siswa yang ditampilkan sudah mencapai batas KKM (${kkm}). Nilai asli tetap dipertahankan.`);
  }
}

function applyProportionalCurve() {
  if (!activeExam.value) return;
  const kkm = Number(activeExam.value.kkm) || 75;
  const validScores = filteredActiveStudents.value
    .map(s => Number(s.total_score))
    .filter(n => !isNaN(n) && n !== null);

  if (validScores.length === 0) {
    toast.error('Belum ada siswa yang memiliki nilai asli.');
    return;
  }

  const minRaw = Math.min(...validScores);
  const maxRaw = Math.max(...validScores);
  const targetMax = Math.max(98, maxRaw);

  filteredActiveStudents.value.forEach(s => {
    const raw = Number(s.total_score);
    if (isNaN(raw)) return;

    let curved = raw;
    if (maxRaw > minRaw) {
      curved = Math.round(kkm + ((raw - minRaw) / (maxRaw - minRaw)) * (targetMax - kkm));
    } else {
      curved = Math.max(kkm, raw);
    }

    if (curved < kkm) curved = kkm;
    if (curved > 100) curved = 100;
    s.remedial_score = Math.max(raw, curved);
  });

  toast.success('Konversi kurva proporsional berhasil diterapkan.');
}

function applyFlatBonus(pts) {
  if (!activeExam.value) return;
  filteredActiveStudents.value.forEach(s => {
    const base = Number(s.remedial_score ?? s.total_score);
    if (isNaN(base)) return;
    s.remedial_score = Math.min(100, Math.max(0, Math.round(base + pts)));
  });
  toast.success(`Bonus +${pts} poin berhasil ditambahkan.`);
}

function resetAdjustedToOriginal() {
  filteredActiveStudents.value.forEach(s => {
    s.remedial_score = s.total_score;
  });
  toast.info('Nilai jadi dikembalikan sama persis dengan nilai asli koreksi.');
}

function clearRemedialScores() {
  filteredActiveStudents.value.forEach(s => {
    s.remedial_score = null;
  });
  toast.info('Nilai jadi berhasil dikosongkan.');
}

async function saveAdjustedScores() {
  if (!activeExam.value) return;
  gradingProcessing.value = true;
  try {
    const submissionsPayload = activeStudents.value.map(s => {
      const hasAnswersObj = s.student_answers && Object.keys(s.student_answers).length > 0;
      return {
        student_id: s.id,
        answers: hasAnswersObj ? s.student_answers : (s.answer_string || ''),
        essay_scores: s.essay_scores || {},
        remedial_score: (s.remedial_score !== null && s.remedial_score !== undefined && s.remedial_score !== '') ? Number(s.remedial_score) : null
      };
    });

    await api.post(`/teacher/exam-corrections/${activeExam.value.id}/grade`, {
      submissions: submissionsPayload
    });

    toast.success('Nilai jadi (rapor) berhasil disimpan ke database!');
    await openExamDetail(activeExam.value.id);
    activeTab.value = 'adjusted';
  } catch (err) {
    toast.error(err.response?.data?.message || 'Gagal menyimpan nilai jadi.');
  } finally {
    gradingProcessing.value = false;
  }
}

async function downloadExcel(id) {
  try {
    const token = localStorage.getItem('token') || '';
    const params = new URLSearchParams();
    if (activeExam.value && Number(activeExam.value.id) === Number(id) && selectedStudentRombel.value !== 'all') {
      params.set('rombel', selectedStudentRombel.value);
    }
    const qs = params.toString() ? `?${params.toString()}` : '';
    const response = await fetch(`/api/teacher/exam-corrections/${id}/export-excel${qs}`, {
      headers: {
        'Authorization': token ? `Bearer ${token}` : '',
        'Accept': 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet, application/json',
      },
    });
    if (!response.ok) throw new Error('Gagal mengunduh file Excel');

    const blob = await response.blob();
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `Rekap_Ujian_${id}.xlsx`;
    document.body.appendChild(a);
    a.click();
    window.URL.revokeObjectURL(url);
    a.remove();
  } catch (err) {
    toast.error(err.message || 'Gagal mengunduh file Excel.');
  }
}

async function confirmDelete(exam) {
  const isConfirmed = await confirm({
    title: 'Hapus Paket Ujian',
    message: `Apakah mase yakin ingin menghapus paket ujian "${exam.title}"? Semua butir soal, data lembar jawaban & nilai ujian ini akan ikut terhapus permanen.`,
    type: 'danger',
    confirmText: 'Ya, Hapus Paket Ujian',
    cancelText: 'Batal'
  });
  if (!isConfirmed) return;

  try {
    await api.delete(`/teacher/exam-corrections/${exam.id}`);
    toast.success('Paket ujian berhasil dihapus.');
    fetchExams();
  } catch (err) {
    toast.error('Gagal menghapus ujian.');
  }
}

// --- PRINT RECAP SHEET (KONSEP 1) HELPERS ---
const QUESTION_TYPE_LABELS = {
  pg: 'PG Biasa',
  pg_complex: 'PG Kompleks',
  true_false: 'Benar / Salah',
  agree_disagree: 'Setuju / Tidak',
  matching: 'Menjodohkan',
  short_answer: 'Isian Singkat',
  essay: 'Uraian / Essay'
};

const activeQuestionTypesList = computed(() => {
  if (!activeQuestions.value || activeQuestions.value.length === 0) return [];
  const typeMap = {};
  activeQuestions.value.forEach(q => {
    const t = q.question_type || 'pg';
    if (!typeMap[t]) {
      typeMap[t] = {
        key: t,
        label: QUESTION_TYPE_LABELS[t] || t,
        count: 0,
        maxScore: 0,
        questions: []
      };
    }
    typeMap[t].count++;
    typeMap[t].maxScore += Number(q.score_weight || 1);
    typeMap[t].questions.push(q);
  });
  return Object.values(typeMap);
});

function checkAnswerMatch(type, studentAns, correctAns) {
  if (studentAns === null || studentAns === undefined || correctAns === null || correctAns === undefined) return false;
  const cleanStudent = String(studentAns).trim();
  const cleanCorrect = String(correctAns).trim();
  if (!cleanStudent || !cleanCorrect) return false;

  if (type === 'pg' || type === 'true_false' || type === 'agree_disagree') {
    return cleanStudent.toUpperCase() === cleanCorrect.toUpperCase();
  }

  if (type === 'pg_complex') {
    const normalize = (str) => {
      let upper = str.toUpperCase();
      let parts = upper.includes(',') ? upper.split(',').map(s => s.trim()) : upper.replace(/\s+/g, '').split('');
      parts = parts.filter(Boolean);
      parts.sort();
      return Array.from(new Set(parts)).join(',');
    };
    return normalize(cleanStudent) === normalize(cleanCorrect);
  }

  if (type === 'matching') {
    const normalizePairs = (str) => {
      let clean = str.toUpperCase().replace(/\s+/g, '').replace(/[-:;]/g, '');
      let items = clean.split(',').filter(Boolean);
      items.sort();
      return items.join(',');
    };
    return normalizePairs(cleanStudent) === normalizePairs(cleanCorrect);
  }

  if (type === 'short_answer') {
    const studentNorm = cleanStudent.replace(/\s+/g, ' ').toLowerCase();
    const synonyms = cleanCorrect.split(/[|\/]/);
    for (const syn of synonyms) {
      if (studentNorm === syn.replace(/\s+/g, ' ').trim().toLowerCase()) {
        return true;
      }
    }
    return false;
  }

  return cleanStudent.toUpperCase() === cleanCorrect.toUpperCase();
}

function calculateStudentTypeScore(student, typeObj) {
  if (!student.has_submitted && !student.answer_string && Object.keys(student.student_answers || {}).length === 0) {
    return {
      earned: 0,
      max: typeObj.maxScore,
      percentage: 0,
      correctCount: 0,
      totalCount: typeObj.count
    };
  }

  let earned = 0;
  let correctCount = 0;

  typeObj.questions.forEach(q => {
    if (q.question_type === 'essay') {
      const sScore = Number(student.essay_scores?.[String(q.question_number)] || 0);
      const cap = Number(q.score_weight || 10);
      earned += Math.min(Math.max(0, sScore), cap);
    } else if (q.question_type === 'short_answer') {
      const sScore = student.essay_scores?.[String(q.question_number)];
      const cap = Number(q.score_weight || 2);
      if (sScore !== undefined && sScore !== null && sScore !== '') {
        const val = Math.min(Math.max(0, Number(sScore)), cap);
        earned += val;
        if (val >= cap) correctCount++;
      } else {
        const studentAns = student.student_answers?.[String(q.question_number)] ?? (student.answer_string ? student.answer_string[q.question_number - 1] : '');
        if (checkAnswerMatch(q.question_type, studentAns, q.correct_answer)) {
          earned += cap;
          correctCount++;
        }
      }
    } else {
      const studentAns = student.student_answers?.[String(q.question_number)] ?? (student.answer_string ? student.answer_string[q.question_number - 1] : '');
      if (checkAnswerMatch(q.question_type, studentAns, q.correct_answer)) {
        earned += Number(q.score_weight || 1);
        correctCount++;
      }
    }
  });

  const max = typeObj.maxScore || 1;
  const percentage = Math.round((earned / max) * 100);

  return {
    earned: Math.round(earned * 10) / 10,
    max: Math.round(max * 10) / 10,
    percentage,
    correctCount,
    totalCount: typeObj.count
  };
}

function getStudentFinalGrade(student) {
  if (!student.has_submitted && !student.answer_string && Object.keys(student.student_answers || {}).length === 0 && student.total_score === null) {
    return '-';
  }
  const kkm = Number(activeExam.value?.kkm || 75);
  const rem = (student.remedial_score !== null && student.remedial_score !== undefined && student.remedial_score !== '') ? Number(student.remedial_score) : null;
  const initial = Number(student.total_score || 0);

  if (rem !== null) {
    return Math.max(initial, rem);
  }
  return initial;
}

function getStudentPrintStatus(student) {
  if (!student.has_submitted && !student.answer_string && Object.keys(student.student_answers || {}).length === 0 && student.total_score === null) {
    return 'Belum Ujian';
  }
  const kkm = Number(activeExam.value?.kkm || 75);
  const rem = (student.remedial_score !== null && student.remedial_score !== undefined && student.remedial_score !== '') ? Number(student.remedial_score) : null;
  const initial = Number(student.total_score || 0);

  if (rem !== null && rem >= kkm && initial < kkm) {
    return 'TUNTAS (REM)';
  }
  if (initial >= kkm) {
    return 'TUNTAS';
  }
  return 'REMEDIAL';
}

function getPrintDateFormatted() {
  const options = { day: 'numeric', month: 'long', year: 'numeric' };
  return new Date().toLocaleDateString('id-ID', options);
}

function getExamTypeFullName(type) {
  const map = {
    uh: 'Penilaian Harian (UH)',
    sts: 'Asesmen Sumatif Tengah Semester (ASTS)',
    sas: 'Asesmen Sumatif Akhir Semester (ASAS)',
    asts: 'Asesmen Sumatif Tengah Semester (ASTS)',
    asas: 'Asesmen Sumatif Akhir Semester (ASAS)',
    pat: 'Penilaian Akhir Tahun (PAT)',
    am: 'Asesmen Madrasah (AM)',
    quiz: 'Kuis / Latihan Harian'
  };
  return map[type] || 'Asesmen Pembelajaran';
}

const printStats = computed(() => {
  const students = filteredActiveStudents.value || [];
  if (students.length === 0) {
    return {
      total: 0,
      participated: 0,
      passedPure: 0,
      passedRemedial: 0,
      totalPassed: 0,
      remedialCount: 0,
      avgScore: 0,
      maxScore: 0,
      minScore: 0,
      passPercentage: 0
    };
  }

  const kkm = Number(activeExam.value?.kkm || 75);
  let passedPure = 0;
  let passedRemedial = 0;
  let remedialCount = 0;
  let totalScoreSum = 0;
  let maxScore = -1;
  let minScore = 999;
  let countedStudents = 0;

  students.forEach(s => {
    const initialScore = Number(s.total_score || 0);
    const hasRemedial = s.remedial_score !== null && s.remedial_score !== undefined && s.remedial_score !== '';
    const remScore = hasRemedial ? Number(s.remedial_score) : null;
    const effectiveGrade = (remScore !== null && remScore >= kkm) ? remScore : initialScore;

    if (s.has_submitted || s.answer_string || (s.student_answers && Object.keys(s.student_answers).length > 0) || s.total_score !== null) {
      countedStudents++;
      totalScoreSum += effectiveGrade;
      if (effectiveGrade > maxScore) maxScore = effectiveGrade;
      if (effectiveGrade < minScore) minScore = effectiveGrade;

      if (remScore !== null && remScore >= kkm && initialScore < kkm) {
        passedRemedial++;
      } else if (initialScore >= kkm) {
        passedPure++;
      } else {
        remedialCount++;
      }
    }
  });

  const totalPassed = passedPure + passedRemedial;
  const avg = countedStudents > 0 ? (totalScoreSum / countedStudents).toFixed(1) : 0;
  const passPct = countedStudents > 0 ? Math.round((totalPassed / countedStudents) * 100) : 0;

  return {
    total: students.length,
    participated: countedStudents,
    passedPure,
    passedRemedial,
    totalPassed,
    remedialCount,
    avgScore: avg,
    maxScore: maxScore >= 0 ? maxScore : 0,
    minScore: minScore <= 100 && minScore >= 0 ? minScore : 0,
    passPercentage: passPct
  };
});

function openPrintPreview() {
  if (!activeExam.value) {
    toast.error('Pilih paket ujian terlebih dahulu.');
    return;
  }
  showStudentModal.value = false;
  selectedStudent.value = null;
  showCreateModal.value = false;
  showPrintModal.value = true;
}

function openAnalysisPrintModal() {
  if (!activeExam.value) {
    toast.error('Pilih paket ujian terlebih dahulu.');
    return;
  }
  if (!analysisData.value) {
    fetchAnalysis();
  }
  showPrintModal.value = false;
  showCreateModal.value = false;
  showStudentModal.value = false;
  showAdjustedPrintModal.value = false;
  showAnalysisPrintModal.value = true;
}

function openAdjustedPrintModal() {
  if (!activeExam.value) {
    toast.error('Pilih paket ujian terlebih dahulu.');
    return;
  }
  showPrintModal.value = false;
  showCreateModal.value = false;
  showStudentModal.value = false;
  showAnalysisPrintModal.value = false;
  showAdjustedPrintModal.value = true;
}

function getImageUrl(path) {
  if (!path) return '';
  if (path.startsWith('http://') || path.startsWith('https://') || path.startsWith('data:')) return path;
  return `/storage/${path.replace(/^\/?storage\//, '')}`;
}

function printDocument() {
  const printElem = document.getElementById('printableRecapSheet');
  if (!printElem) {
    window.print();
    return;
  }

  const content = printElem.innerHTML;
  const printWindow = window.open('', '_blank', 'width=1200,height=850');
  if (!printWindow) {
    window.print();
    return;
  }

  const isF4 = selectedPaperSize.value === 'f4';
  const paperCssSize = isF4 ? '330mm 215mm' : '297mm 210mm';
  const paperTitle = isF4 ? 'F4 / Folio' : 'A4';

  printWindow.document.open();
  printWindow.document.write(`<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Lembar Rekapitulasi Capaian Nilai Asesmen (${paperTitle}) - ${activeExam.value?.title || 'Ujian'}</title>
  <style>
    @page {
      size: ${paperCssSize};
      margin: 8mm 8mm 8mm 8mm;
    }
    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
    }
    body {
      background: #ffffff !important;
      color: #0f172a;
      padding: 4px;
      font-size: 10px;
      line-height: 1.35;
    }
    .text-center { text-align: center; }
    .text-left { text-align: left; }
    .text-right { text-align: right; }
    .font-bold { font-weight: bold; }
    .font-semibold { font-weight: 600; }
    .font-black { font-weight: 900; }
    .font-mono { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; }
    .uppercase { text-transform: uppercase; }
    .underline { text-decoration: underline; }
    
    .flex { display: flex; }
    .flex-col { flex-direction: column; }
    .justify-between { justify-content: space-between; }
    .justify-center { justify-content: center; }
    .justify-end { justify-content: flex-end; }
    .items-center { align-items: center; }
    .items-start { align-items: flex-start; }
    .flex-1 { flex: 1 1 0%; }
    .flex-shrink-0 { flex-shrink: 0; }
    .gap-1 { gap: 4px; }
    .gap-1\\.5 { gap: 6px; }
    .gap-2 { gap: 8px; }
    .gap-3 { gap: 12px; }
    .gap-4 { gap: 16px; }
    .gap-5 { gap: 20px; }
    .gap-6 { gap: 24px; }
    .gap-8 { gap: 32px; }
    .gap-12 { gap: 48px; }
    .gap-x-8 { column-gap: 32px; }
    .gap-y-1\\.5 { row-gap: 6px; }
    .grid { display: grid; }
    .grid-cols-2 { grid-template-columns: repeat(2, 1fr); }
    .grid-cols-4 { grid-template-columns: repeat(4, 1fr); }
    
    .w-full { width: 100%; }
    .w-8 { width: 32px; }
    .w-12 { width: 48px; }
    .w-14 { width: 56px; }
    .w-16 { width: 64px; }
    .w-18 { width: 72px; }
    .w-20 { width: 80px; }
    .w-24 { width: 96px; }
    .w-32 { width: 128px; }
    .w-36 { width: 144px; }
    .h-14 { height: 56px; }
    .h-16 { height: 64px; }
    .h-18 { height: 72px; }
    .h-20 { height: 80px; }
    
    .p-2 { padding: 8px; }
    .p-3 { padding: 12px; }
    .px-1\\.5 { padding-left: 6px; padding-right: 6px; }
    .px-2 { padding-left: 8px; padding-right: 8px; }
    .px-2\\.5 { padding-left: 10px; padding-right: 10px; }
    .px-3 { padding-left: 12px; padding-right: 12px; }
    .px-4 { padding-left: 16px; padding-right: 16px; }
    .py-1 { padding-top: 4px; padding-bottom: 4px; }
    .py-1\\.5 { padding-top: 6px; padding-bottom: 6px; }
    .py-2 { padding-top: 8px; padding-bottom: 8px; }
    .py-3 { padding-top: 12px; padding-bottom: 12px; }
    .py-6 { padding-top: 24px; padding-bottom: 24px; }
    .pb-2 { padding-bottom: 8px; }
    .pb-3 { padding-bottom: 12px; }
    .pt-2 { padding-top: 8px; }
    .pt-4 { padding-top: 16px; }
    .pt-6 { padding-top: 24px; }
    .pr-2 { padding-right: 8px; }
    .pr-6 { padding-right: 24px; }
    .pr-10 { padding-right: 40px; }
    .pr-14 { padding-right: 56px; }
    .mr-2 { margin-right: 8px; }
    .mb-1 { margin-bottom: 4px; }
    .mb-2 { margin-bottom: 8px; }
    .mb-4 { margin-bottom: 16px; }
    .mt-0\\.5 { margin-top: 2px; }
    .mt-1 { margin-top: 4px; }
    .mt-2 { margin-top: 8px; }
    
    .space-y-1 > * + * { margin-top: 4px; }
    .space-y-1\\.5 > * + * { margin-top: 6px; }
    .space-y-5 > * + * { margin-top: 20px; }
    
    .border { border: 1px solid #94a3b8; }
    .border-b { border-bottom: 1px solid #94a3b8; }
    .border-b-2 { border-bottom: 2px solid #0f172a; }
    .border-b-4 { border-bottom: 4px solid #0f172a; }
    .border-double { border-bottom-style: double; }
    .border-slate-200 { border-color: #e2e8f0; }
    .border-slate-300 { border-color: #cbd5e1; }
    .border-slate-900 { border-color: #0f172a; }
    .border-teal-200 { border-color: #99f6e4; }
    .border-teal-300 { border-color: #5eead4; }
    
    .rounded { border-radius: 4px; }
    .rounded-lg { border-radius: 8px; }
    .rounded-xl { border-radius: 12px; }
    .rounded-2xl { border-radius: 16px; }
    
    .bg-white { background-color: #ffffff; }
    .bg-slate-50 { background-color: #f8fafc !important; }
    .bg-slate-100 { background-color: #f1f5f9 !important; }
    .bg-slate-150 { background-color: #e6edf4 !important; }
    .bg-slate-200 { background-color: #e2e8f0 !important; }
    .bg-teal-50 { background-color: #f0fdfa !important; }
    .bg-teal-100 { background-color: #ccfbf1 !important; }
    .bg-teal-800 { background-color: #115e59 !important; color: white !important; }
    
    .text-white { color: #ffffff !important; }
    .text-slate-400 { color: #94a3b8; }
    .text-slate-500 { color: #64748b; }
    .text-slate-600 { color: #475569; }
    .text-slate-700 { color: #334155; }
    .text-slate-800 { color: #1e293b; }
    .text-slate-900 { color: #0f172a; }
    .text-emerald-700 { color: #047857; }
    .text-teal-700 { color: #0f766e; }
    .text-teal-800 { color: #115e59; }
    .text-teal-900 { color: #134e4a; }
    .text-rose-600 { color: #e11d48; }
    
    .text-xs { font-size: 10px; }
    .text-sm { font-size: 11px; }
    .text-base { font-size: 12px; }
    .text-lg { font-size: 14px; }
    .text-xl { font-size: 16px; }
    .text-2xl { font-size: 18px; }
    .text-\\[8px\\] { font-size: 8px; }
    .text-\\[9px\\] { font-size: 9px; }
    .text-\\[10px\\] { font-size: 10px; }
    .text-\\[11px\\] { font-size: 11px; }
    
    table {
      width: 100% !important;
      table-layout: auto !important;
      border-collapse: collapse;
      margin-top: 6px;
      page-break-inside: auto;
    }
    tr {
      page-break-inside: avoid;
      page-break-after: auto;
    }
    th, td {
      border: 1px solid #94a3b8;
      padding: 3px 5px;
    }
    thead {
      display: table-header-group;
    }
    tfoot {
      display: table-footer-group;
    }
    img {
      max-width: 100%;
      height: auto;
      object-fit: contain;
    }
    .break-inside-avoid {
      page-break-inside: avoid;
      break-inside: avoid;
    }
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
  </style>
</head>
<body>
  <div style="width: 100%; max-width: 100%;">
    ${content}
  </div>
</body>
</html>`);
  printWindow.document.close();
  printWindow.focus();
  setTimeout(() => {
    printWindow.print();
    printWindow.close();
  }, 400);
}

function printAnalysisDocument() {
  const printElem = document.getElementById('printableAnalysisSheet');
  if (!printElem) {
    window.print();
    return;
  }

  const content = printElem.innerHTML;
  const printWindow = window.open('', '_blank', 'width=1200,height=850');
  if (!printWindow) {
    window.print();
    return;
  }

  const isF4 = selectedAnalysisPaperSize.value === 'f4';
  const paperCssSize = isF4 ? '330mm 215mm' : '297mm 210mm';
  const paperTitle = isF4 ? 'F4 / Folio' : 'A4';

  printWindow.document.open();
  printWindow.document.write(`<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Laporan Analisis Butir Soal & Daya Serap (${paperTitle}) - ${activeExam.value?.title || 'Ujian'}</title>
  <style>
    @page {
      size: ${paperCssSize};
      margin: 8mm 8mm 8mm 8mm;
    }
    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
    }
    body {
      background: #ffffff !important;
      color: #0f172a;
      padding: 0;
      margin: 0;
      font-size: ${isF4 ? '10px' : '9.5px'};
      line-height: 1.35;
    }
    .text-center { text-align: center; }
    .text-left { text-align: left; }
    .text-right { text-align: right; }
    .font-bold { font-weight: bold; }
    .font-semibold { font-weight: 600; }
    .font-black { font-weight: 900; }
    .font-mono { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; }
    .uppercase { text-transform: uppercase; }
    .underline { text-decoration: underline; }
    
    .flex { display: flex; }
    .flex-col { flex-direction: column; }
    .justify-between { justify-content: space-between; }
    .justify-center { justify-content: center; }
    .justify-end { justify-content: flex-end; }
    .items-center { align-items: center; }
    .items-start { align-items: flex-start; }
    .flex-1 { flex: 1 1 0%; }
    .flex-shrink-0 { flex-shrink: 0; }
    .gap-1 { gap: 4px; }
    .gap-1\\.5 { gap: 6px; }
    .gap-2 { gap: 8px; }
    .gap-3 { gap: 12px; }
    .gap-4 { gap: 16px; }
    .gap-5 { gap: 20px; }
    .gap-8 { gap: 32px; }
    .gap-x-8 { column-gap: 32px; }
    .gap-y-1\\.5 { row-gap: 6px; }
    .grid { display: grid; }
    .grid-cols-2 { grid-template-columns: repeat(2, 1fr); }
    .grid-cols-3 { grid-template-columns: repeat(3, 1fr); }
    .grid-cols-4 { grid-template-columns: repeat(4, 1fr); }
    
    .w-full { width: 100%; }
    .w-8 { width: 32px; }
    .w-14 { width: 56px; }
    .w-16 { width: 64px; }
    .w-18 { width: 72px; }
    .w-20 { width: 80px; }
    .w-24 { width: 96px; }
    .w-28 { width: 112px; }
    .w-32 { width: 128px; }
    .w-36 { width: 144px; }
    .h-14 { height: 56px; }
    .h-16 { height: 64px; }
    .h-18 { height: 72px; }
    .h-20 { height: 80px; }
    .h-36 { height: 144px; }
    .min-w-\\[20px\\] { min-width: 20px; }
    
    .p-2 { padding: 8px; }
    .p-3 { padding: 12px; }
    .p-4 { padding: 16px; }
    .px-1 { padding-left: 4px; padding-right: 4px; }
    .px-2 { padding-left: 8px; padding-right: 8px; }
    .px-3 { padding-left: 12px; padding-right: 12px; }
    .py-0\\.5 { padding-top: 2px; padding-bottom: 2px; }
    .py-1 { padding-top: 4px; padding-bottom: 4px; }
    .py-1\\.5 { padding-top: 6px; padding-bottom: 6px; }
    .py-2 { padding-top: 8px; padding-bottom: 8px; }
    .pb-1 { padding-bottom: 4px; }
    .pb-1\\.5 { padding-bottom: 6px; }
    .pb-2 { padding-bottom: 8px; }
    .pb-3 { padding-bottom: 12px; }
    .pt-1 { padding-top: 4px; }
    .pt-2 { padding-top: 8px; }
    .pt-4 { padding-top: 16px; }
    .pr-6 { padding-right: 24px; }
    .pr-14 { padding-right: 56px; }
    .mr-2 { margin-right: 8px; }
    .mb-1 { margin-bottom: 4px; }
    .mb-2 { margin-bottom: 8px; }
    .mb-4 { margin-bottom: 16px; }
    .mt-1 { margin-top: 4px; }
    .-mt-0\\.5 { margin-top: -2px; }
    
    .space-y-1 > * + * { margin-top: 4px; }
    .space-y-1\\.5 > * + * { margin-top: 6px; }
    .space-y-2 > * + * { margin-top: 8px; }
    .space-y-5 > * + * { margin-top: 20px; }
    
    .border { border: 1px solid #94a3b8; }
    .border-b { border-bottom: 1px solid #94a3b8; }
    .border-b-2 { border-bottom: 2px solid #0f172a; }
    .border-b-4 { border-bottom: 4px solid #0f172a; }
    .border-dashed { border-style: dashed; }
    .border-double { border-bottom-style: double; }
    .border-slate-200 { border-color: #e2e8f0; }
    .border-slate-300 { border-color: #cbd5e1; }
    .border-slate-400 { border-color: #94a3b8; }
    .border-slate-800 { border-color: #1e293b; }
    .border-slate-900 { border-color: #0f172a; }
    .border-emerald-400 { border-color: #34d399; }
    .border-rose-400 { border-color: #fb7185; }
    
    .rounded { border-radius: 4px; }
    .rounded-sm { border-radius: 2px; }
    .rounded-lg { border-radius: 8px; }
    .rounded-xl { border-radius: 12px; }
    .rounded-2xl { border-radius: 16px; }
    .rounded-t-sm { border-top-left-radius: 2px; border-top-right-radius: 2px; }
    
    .bg-white { background-color: #ffffff; }
    .bg-slate-50 { background-color: #f8fafc !important; }
    .bg-slate-100 { background-color: #f1f5f9 !important; }
    .bg-slate-200 { background-color: #e2e8f0 !important; }
    .bg-emerald-500 { background-color: #10b981 !important; }
    .bg-amber-400 { background-color: #fbbf24 !important; }
    .bg-rose-500 { background-color: #f43f5e !important; }
    .bg-teal-800 { background-color: #115e59 !important; color: white !important; }
    
    .text-white { color: #ffffff !important; }
    .text-slate-400 { color: #94a3b8; }
    .text-slate-500 { color: #64748b; }
    .text-slate-600 { color: #475569; }
    .text-slate-700 { color: #334155; }
    .text-slate-800 { color: #1e293b; }
    .text-slate-900 { color: #0f172a; }
    .text-emerald-700 { color: #047857; }
    .text-amber-700 { color: #b45309; }
    .text-rose-700 { color: #be123c; }
    .text-rose-800 { color: #9f1239; }
    .text-teal-800 { color: #115e59; }
    .text-teal-900 { color: #134e4a; }
    
    .text-xs { font-size: 10px; }
    .text-sm { font-size: 11px; }
    .text-base { font-size: 12px; }
    .text-lg { font-size: 14px; }
    .text-xl { font-size: 16px; }
    .text-2xl { font-size: 18px; }
    .text-\\[7\\.5px\\] { font-size: 7.5px; }
    .text-\\[8px\\] { font-size: 8px; }
    .text-\\[9px\\] { font-size: 9px; }
    .text-\\[10px\\] { font-size: 10px; }
    .text-\\[11px\\] { font-size: 11px; }
    
    .relative { position: relative; }
    .absolute { position: absolute; }
    .inset-x-0 { left: 0; right: 0; }
    .bottom-\\[70\\%\\] { bottom: 70%; }
    .bottom-\\[30\\%\\] { bottom: 30%; }
    .-left-6 { left: -24px; }
    .-top-2 { top: -8px; }
    .pointer-events-none { pointer-events: none; }
    
    table {
      width: 100% !important;
      table-layout: auto !important;
      border-collapse: collapse;
      margin-top: 6px;
      page-break-inside: auto;
    }
    tr {
      page-break-inside: avoid;
      page-break-after: auto;
    }
    th, td {
      border: 1px solid #94a3b8;
      padding: 3px 5px;
    }
    thead {
      display: table-header-group;
    }
    tfoot {
      display: table-footer-group;
    }
    img {
      max-width: 100%;
      height: auto;
      object-fit: contain;
    }
    .break-inside-avoid {
      page-break-inside: avoid;
      break-inside: avoid;
    }
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
  </style>
</head>
<body>
  <div style="width: 100%; max-width: 100%;">
    ${content}
  </div>
</body>
</html>`);
  printWindow.document.close();
  printWindow.focus();
  setTimeout(() => {
    printWindow.print();
    printWindow.close();
  }, 400);
}

function printAdjustedDocument() {
  const printElem = document.getElementById('printableAdjustedSheet');
  if (!printElem) {
    window.print();
    return;
  }

  const content = printElem.innerHTML;
  const printWindow = window.open('', '_blank', 'width=1200,height=850');
  if (!printWindow) {
    window.print();
    return;
  }

  const isF4 = selectedAdjustedPaperSize.value === 'f4';
  const isPortrait = selectedAdjustedOrientation.value === 'portrait';
  let paperCssSize = isPortrait ? (isF4 ? '215mm 330mm' : '210mm 297mm') : (isF4 ? '330mm 215mm' : '297mm 210mm');
  const paperTitle = (isF4 ? 'F4 / Folio' : 'A4') + (isPortrait ? ' Potret' : ' Lanskap');

  printWindow.document.open();
  printWindow.document.write(`<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Daftar Rekapitulasi Nilai Asesmen (${paperTitle}) - ${activeExam.value?.title || 'Ujian'}</title>
  <style>
    @page {
      size: ${paperCssSize};
      margin: 8mm 8mm 8mm 8mm;
    }
    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
    }
    body {
      background: #ffffff !important;
      color: #0f172a;
      padding: 0;
      margin: 0;
      font-size: ${isPortrait ? (isF4 ? '10px' : '9.5px') : (isF4 ? '11px' : '10px')};
      line-height: 1.35;
    }
    .text-center { text-align: center; }
    .text-left { text-align: left; }
    .text-right { text-align: right; }
    .font-bold { font-weight: bold; }
    .font-semibold { font-weight: 600; }
    .font-black { font-weight: 900; }
    .font-mono { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; }
    .uppercase { text-transform: uppercase; }
    .underline { text-decoration: underline; }
    
    .flex { display: flex; }
    .flex-col { flex-direction: column; }
    .justify-between { justify-content: space-between; }
    .justify-center { justify-content: center; }
    .justify-end { justify-content: flex-end; }
    .items-center { align-items: center; }
    .items-start { align-items: flex-start; }
    .flex-1 { flex: 1 1 0%; }
    .flex-shrink-0 { flex-shrink: 0; }
    .gap-1 { gap: 4px; }
    .gap-2 { gap: 8px; }
    .gap-3 { gap: 12px; }
    .gap-4 { gap: 16px; }
    .gap-5 { gap: 20px; }
    .gap-8 { gap: 32px; }
    .gap-x-8 { column-gap: 32px; }
    .gap-y-1\\.5 { row-gap: 6px; }
    .grid { display: grid; }
    .grid-cols-2 { grid-template-columns: repeat(2, 1fr); }
    .grid-cols-4 { grid-template-columns: repeat(4, 1fr); }
    
    .w-full { width: 100%; }
    .w-10 { width: 40px; }
    .w-12 { width: 48px; }
    .w-14 { width: 56px; }
    .w-18 { width: 72px; }
    .w-20 { width: 80px; }
    .w-24 { width: 96px; }
    .w-28 { width: 112px; }
    .w-32 { width: 128px; }
    .w-36 { width: 144px; }
    .h-18 { height: 72px; }
    .h-20 { height: 80px; }
    
    .p-2 { padding: 8px; }
    .p-3 { padding: 12px; }
    .p-4 { padding: 16px; }
    .px-2 { padding-left: 8px; padding-right: 8px; }
    .px-3 { padding-left: 12px; padding-right: 12px; }
    .px-4 { padding-left: 16px; padding-right: 16px; }
    .py-0\\.5 { padding-top: 2px; padding-bottom: 2px; }
    .py-1 { padding-top: 4px; padding-bottom: 4px; }
    .py-1\\.5 { padding-top: 6px; padding-bottom: 6px; }
    .py-2 { padding-top: 8px; padding-bottom: 8px; }
    .py-3 { padding-top: 12px; padding-bottom: 12px; }
    .pb-3 { padding-bottom: 12px; }
    .pt-1 { padding-top: 4px; }
    .pt-4 { padding-top: 16px; }
    .pt-6 { padding-top: 24px; }
    .mb-4 { margin-bottom: 16px; }
    .pr-6 { padding-right: 24px; }
    .pr-14 { padding-right: 56px; }
    
    .border { border: 1px solid #cbd5e1; }
    .border-b { border-bottom: 1px solid #cbd5e1; }
    .border-b-4 { border-bottom: 4px double #0f172a; }
    .border-double { border-style: double; }
    .border-slate-200 { border-color: #e2e8f0; }
    .border-slate-300 { border-color: #cbd5e1; }
    .border-slate-400 { border-color: #94a3b8; }
    .border-slate-900 { border-color: #0f172a; }
    .border-teal-300 { border-color: #5eead4; }
    .border-emerald-200 { border-color: #a7f3d0; }
    .border-emerald-300 { border-color: #6ee7b7; }
    .border-amber-200 { border-color: #fde68a; }
    
    .rounded { border-radius: 4px; }
    .rounded-lg { border-radius: 8px; }
    .rounded-xl { border-radius: 12px; }
    .rounded-2xl { border-radius: 16px; }
    
    .bg-white { background-color: #ffffff; }
    .bg-slate-50 { background-color: #f8fafc; }
    .bg-slate-100 { background-color: #f1f5f9; }
    .bg-teal-800 { background-color: #115e59; }
    .bg-teal-100 { background-color: #ccfbf1; }
    .bg-emerald-50 { background-color: #ecfdf5; }
    .bg-emerald-100 { background-color: #d1fae5; }
    .bg-amber-50 { background-color: #fffbeb; }
    .bg-amber-50\\/50 { background-color: rgba(255, 251, 235, 0.5); }
    
    .text-white { color: #ffffff; }
    .text-slate-400 { color: #94a3b8; }
    .text-slate-500 { color: #64748b; }
    .text-slate-600 { color: #475569; }
    .text-slate-700 { color: #334155; }
    .text-slate-800 { color: #1e293b; }
    .text-slate-900 { color: #0f172a; }
    .text-teal-700 { color: #0f766e; }
    .text-teal-800 { color: #115e59; }
    .text-teal-900 { color: #134e4a; }
    .text-emerald-700 { color: #047857; }
    .text-emerald-800 { color: #065f46; }
    .text-emerald-900 { color: #064e3b; }
    .text-amber-800 { color: #92400e; }
    .text-amber-900 { color: #78350f; }
    .text-rose-600 { color: #e11d48; }
    .text-rose-700 { color: #be123c; }
    
    .text-xs { font-size: 10px; }
    .text-sm { font-size: 11px; }
    .text-base { font-size: 13px; }
    .text-lg { font-size: 15px; }
    .text-xl { font-size: 17px; }
    .text-2xl { font-size: 19px; }
    .text-\\[9px\\] { font-size: 9px; }
    .text-\\[10px\\] { font-size: 10px; }
    .text-\\[11px\\] { font-size: 11px; }
    
    table {
      width: 100% !important;
      border-collapse: collapse;
      margin-top: 8px;
    }
    th, td {
      border: 1px solid #94a3b8;
      padding: 4px 6px;
    }
    thead {
      display: table-header-group;
    }
    tr {
      page-break-inside: avoid;
    }
    img {
      max-width: 100%;
      height: auto;
      object-fit: contain;
    }
    .break-inside-avoid {
      page-break-inside: avoid;
      break-inside: avoid;
    }
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
  </style>
</head>
<body>
  <div style="width: 100%; max-width: 100%;">
    ${content}
  </div>
</body>
</html>`);
  printWindow.document.close();
  printWindow.focus();
  setTimeout(() => {
    printWindow.print();
    printWindow.close();
  }, 400);
}

async function exportToWord() {
  if (!activeExam.value) {
    toast.error('Data ujian tidak ditemukan.');
    return;
  }

  toast.info('Menyiapkan dokumen Word...');

  // 1. Dapatkan Base64 Logo Madrasah secara asynchronous & akurat
  let logoData = null;

  // Coba metode 1: Tangkap dari elemen Canvas DOM jika sudah dirender
  try {
    const printImg = document.querySelector('#printableRecapSheet img');
    if (printImg && printImg.complete && printImg.naturalWidth > 0) {
      const canvas = document.createElement('canvas');
      canvas.width = printImg.naturalWidth;
      canvas.height = printImg.naturalHeight;
      const ctx = canvas.getContext('2d');
      ctx.drawImage(printImg, 0, 0);
      const dataUrl = canvas.toDataURL('image/png');
      const b64 = dataUrl.split(',')[1];
      if (b64 && b64.length > 50) {
        logoData = { base64: b64, mime: 'image/png' };
      }
    }
  } catch (e) {
    console.warn('Canvas DOM capture error:', e);
  }

  // Coba metode 2: Ambil langsung dari file logo via fetch jika canvas gagal atau belum dibuka
  if (!logoData) {
    const candidates = [
      schoolProfile.value?.app_logo_url,
      schoolProfile.value?.app_logo ? getImageUrl(schoolProfile.value.app_logo) : null,
      '/logo.png'
    ].filter(Boolean);

    for (const candidate of candidates) {
      try {
        const url = candidate.startsWith('http') ? candidate : (window.location.origin + candidate);
        const res = await fetch(url);
        if (res.ok) {
          const blob = await res.blob();
          const b64 = await new Promise((resolve) => {
            const reader = new FileReader();
            reader.onloadend = () => {
              const resStr = String(reader.result || '');
              resolve(resStr.split(',')[1] || '');
            };
            reader.readAsDataURL(blob);
          });
          if (b64 && b64.length > 50) {
            logoData = { base64: b64, mime: blob.type || 'image/png' };
            break;
          }
        }
      } catch (err) {
        console.warn('Fetch logo candidate error:', err);
      }
    }
  }

  // Siapkan markup logo tunggal yang bersih & kompatibel
  let logoImgHtml = '';
  if (logoData) {
    logoImgHtml = `<img width="80" height="80" src="logo_madrasah.png" style="width:80px;height:80px;object-fit:contain;" alt="Logo Madrasah" />`;
  } else {
    logoImgHtml = `<div style="width: 70px; height: 70px; line-height: 70px; text-align: center; background-color: #000000; color: #ffffff; font-weight: 900; font-size: 16pt; border-radius: 6px;">MTS</div>`;
  }

  // 2. Kolom Bentuk Soal Dinamis (Warna tegas & border solid)
  const qTypes = activeQuestionTypesList.value || [];
  let thQTypes = '';
  let thQTypesSub = '';

  if (qTypes.length > 0) {
    thQTypes = `<th colspan="${qTypes.length}" style="border: 1pt solid #000000; padding: 5pt 3pt; background-color: #cbd5e1; color: #000000; font-weight: 900; font-size: 8.5pt; text-align: center;">CAPAIAN NILAI PER BENTUK SOAL (POIN / MAKS)</th>`;
    thQTypesSub = qTypes.map(t => `
      <th style="border: 1pt solid #000000; padding: 4pt 2.5pt; background-color: #e2e8f0; text-align: center; font-size: 8pt; min-width: 60pt;">
        <div style="font-weight: 900; color: #000000;">${t.label}</div>
        <div style="font-size: 7.5pt; color: #000000; font-weight: normal;">(${t.count} Soal • Maks ${t.maxScore})</div>
      </th>
    `).join('');
  }

  // 3. Baris Data Siswa (Teks hitam pekat tegas & kontras tinggi)
  const students = filteredActiveStudents.value || [];
  const kkm = Number(activeExam.value?.kkm || 75);

  let rowsHtml = '';
  if (students.length === 0) {
    const totalCols = 8 + qTypes.length;
    rowsHtml = `<tr><td colspan="${totalCols}" align="center" style="border: 1pt solid #000000; padding: 12pt; color: #000000; font-style: italic;">Tidak ada data siswa pada kelas ini.</td></tr>`;
  } else {
    rowsHtml = students.map((student, idx) => {
      const typeScoresHtml = qTypes.map(t => {
        const score = calculateStudentTypeScore(student, t);
        return `
          <td align="center" style="border: 1pt solid #000000; padding: 3.5pt 2pt; font-size: 8.5pt;">
            <div style="font-weight: 900; color: #000000;">${score.earned}</div>
            <div style="font-size: 7.5pt; color: #333333; font-weight: 600;">(${score.percentage}%)</div>
          </td>
        `;
      }).join('');

      const initialScore = student.total_score !== null ? student.total_score : '-';
      const initialScoreHtml = (student.total_score !== null && student.total_score < kkm)
        ? `<b style="color: #dc2626; font-size: 9pt;">${initialScore}</b>`
        : `<b style="color: #000000; font-size: 9pt;">${initialScore}</b>`;

      const remScore = (student.remedial_score !== null && student.remedial_score !== undefined && student.remedial_score !== '')
        ? `<b style="color: #0f766e; font-size: 9pt;">${student.remedial_score}</b>`
        : `<span style="color: #666666; font-weight: bold;">-</span>`;

      const finalGrade = getStudentFinalGrade(student);
      const status = getStudentPrintStatus(student);

      let statusHtml = '';
      if (status === 'TUNTAS') {
        statusHtml = '<b style="color: #15803d; font-size: 8.5pt;">TUNTAS</b>';
      } else if (status === 'TUNTAS (REM)') {
        statusHtml = '<b style="color: #0f766e; font-size: 8.5pt;">TUNTAS (REM)</b>';
      } else if (status === 'REMEDIAL') {
        statusHtml = '<b style="color: #dc2626; font-size: 8.5pt;">REMEDIAL</b>';
      } else {
        statusHtml = '<span style="color: #64748b; font-size: 8pt; font-weight: bold;">BELUM UJIAN</span>';
      }

      const rombelTag = (isMultiRombelExam.value && selectedStudentRombel.value === 'all' && student.origin_class_name && student.origin_class_name !== '-')
        ? ` <span style="font-size: 8pt; color: #0f766e;">(${student.origin_class_name})</span>`
        : '';

      return `
        <tr style="background-color: ${idx % 2 === 1 ? '#f8fafc' : '#ffffff'};">
          <td align="center" style="border: 1pt solid #000000; padding: 3.5pt 2pt; font-weight: bold; color: #000000; font-size: 8.5pt;">${idx + 1}</td>
          <td align="center" style="border: 1pt solid #000000; padding: 3.5pt 2pt; font-family: Arial, sans-serif; font-size: 8.5pt; font-weight: bold; color: #000000;">${student.nisn || '-'}</td>
          <td align="left" style="border: 1pt solid #000000; padding: 3.5pt 6pt; font-weight: bold; font-size: 9pt; color: #000000;">${student.name}${rombelTag}</td>
          <td align="center" style="border: 1pt solid #000000; padding: 3.5pt 2pt; font-weight: bold; font-size: 8.5pt; color: #000000;">${student.gender || '-'}</td>
          ${typeScoresHtml}
          <td align="center" style="border: 1pt solid #000000; padding: 3.5pt 2pt;">${initialScoreHtml}</td>
          <td align="center" style="border: 1pt solid #000000; padding: 3.5pt 2pt;">${remScore}</td>
          <td align="center" style="border: 1pt solid #000000; padding: 3.5pt 2pt; background-color: #cbd5e1;"><b style="font-size: 9.5pt; color: #000000;">${finalGrade}</b></td>
          <td align="center" style="border: 1pt solid #000000; padding: 3.5pt 2pt;">${statusHtml}</td>
        </tr>
      `;
    }).join('');
  }

  const komposisiStr = activeQuestionTypesList.value.map(t => `${t.count} ${t.label}`).join(', ');

  const isF4 = selectedPaperSize.value === 'f4';
  const msoPaperSize = isF4 ? '935.4pt 609.4pt' : '841.9pt 595.3pt';
  const paperNameDesc = isF4 ? 'F4 / Folio Landscape (33.0cm x 21.5cm)' : 'A4 Landscape (29.7cm x 21.0cm)';
  const paperTag = isF4 ? 'F4' : 'A4';

  // 4. HTML Template Dokumen Resmi dengan Standar Word (Tegas & Tebal)
  const wordHtml = `
<html xmlns:o="urn:schemas-microsoft-com:office:office"
      xmlns:w="urn:schemas-microsoft-com:office:word"
      xmlns="http://www.w3.org/TR/REC-html40">
<head>
  <meta charset="utf-8">
  <title>Lembar Rekapitulasi Capaian Nilai Asesmen (${paperTag}) - ${activeExam.value.title || 'Ujian'}</title>
  <!--[if gte mso 9]>
  <xml>
    <w:WordDocument>
      <w:View>Print</w:View>
      <w:Zoom>100</w:Zoom>
      <w:DoNotOptimizeForBrowser/>
    </w:WordDocument>
  </xml>
  <![endif]-->
  <style>
    @page Section1 {
      size: ${msoPaperSize}; /* ${paperNameDesc} */
      mso-page-orientation: landscape;
      margin: 18.0pt 24.0pt 18.0pt 24.0pt;
    }
    div.Section1 {
      page: Section1;
      font-family: Arial, Helvetica, sans-serif;
      color: #000000;
    }
    table {
      border-collapse: collapse;
      mso-table-lspace: 0pt;
      mso-table-rspace: 0pt;
    }
  </style>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; color: #000000; margin: 0; padding: 0;">
  <div class="Section1">
    <!-- 1. KOP RESMI MADRASAH DENGAN GARIS GANDA RAPAT -->
    <table width="100%" border="0" cellpadding="0" cellspacing="0" style="border-collapse: collapse; border: none; width: 100%; margin-bottom: 8pt;">
      <tr>
        <td width="90" align="center" valign="middle" style="padding-right: 12pt; padding-bottom: 8pt; border: none;">
          ${logoImgHtml}
        </td>
        <td align="center" valign="middle" style="border: none; text-align: center; padding-bottom: 8pt;">
          <div style="font-size: 10pt; font-weight: bold; letter-spacing: 1.5pt; text-transform: uppercase; color: #000000;">
            ${schoolProfile.value?.school_foundation || 'YAYASAN PENDIDIKAN ISLAM AL-HASANAH'}
          </div>
          <div style="font-size: 16pt; font-weight: 900; text-transform: uppercase; color: #000000; letter-spacing: 0.5pt; margin-top: 2pt; margin-bottom: 2pt;">
            ${schoolProfile.value?.school_name || 'MADRASAH TSANAWIYAH AL - HASANAH'}
          </div>
          <div style="font-size: 9pt; font-weight: bold; color: #000000;">
            ${cleanKopTagline(schoolProfile.value?.school_tagline)} • Status: ${schoolProfile.value?.school_accreditation || 'TERAKREDITASI A'}
          </div>
          <div style="font-size: 8.5pt; color: #000000; margin-top: 2pt;">
            ${schoolProfile.value?.school_address || 'Jl. Ciapus Sukamakmur No.05, Ciomas, Bogor'}
          </div>
          <div style="font-size: 8pt; color: #000000; font-family: Arial, monospace; font-weight: bold; margin-top: 2pt;">
            Telp: ${schoolProfile.value?.school_phone || '081617666017'} • Email: ${schoolProfile.value?.school_email || 'mtsalhasanah.ciomas@gmail.com'}
          </div>
        </td>
      </tr>
      <tr>
        <td colspan="2" style="border: none; border-bottom: 3px double #000000; mso-border-bottom-alt: double windowtext 2.25pt; height: 2pt; font-size: 1pt; line-height: 1pt; padding: 0;">&nbsp;</td>
      </tr>
    </table>

    <!-- 2. JUDUL LEMBAR REKAPITULASI (UNDERLINE RAPAT PADA TEKS) -->
    <div style="text-align: center; margin-top: 10pt; margin-bottom: 10pt;">
      <div style="font-size: 12pt; font-weight: 900; text-transform: uppercase; letter-spacing: 0.5pt; color: #000000;">
        <u>LEMBAR REKAPITULASI CAPAIAN NILAI ASESMEN PER BENTUK SOAL</u>
      </div>
      <div style="font-size: 9pt; font-weight: bold; text-transform: uppercase; color: #000000; margin-top: 3pt;">
        ${getExamTypeFullName(activeExam.value.exam_type)} • SEMESTER ${formatSemester(activeExam.value.semester || activeExam.value.academic_year?.semester)} • TAHUN PELAJARAN ${formatAcademicYear(activeExam.value)}
      </div>
    </div>

    <!-- 3. METADATA ASESMEN (KOTAK 2 KOLOM TEGAS) -->
    <table width="100%" border="1" cellspacing="0" cellpadding="6" style="border-collapse: collapse; border: 1.5pt solid #000000; background-color: #f1f5f9; margin-bottom: 8pt; width: 100%;">
      <tr>
        <td width="50%" valign="top" style="padding: 6pt 10pt; font-size: 9pt; color: #000000; line-height: 1.5; border: none;">
          <div><b style="color: #000000;">Mata Pelajaran :</b> <span style="font-weight: 900; color: #000000;">${activeExam.value.subject?.name || '-'}</span></div>
          <div><b style="color: #000000;">Kelas / Rombel :</b> <span style="font-weight: 900; color: #000000;">${printClassDisplay.value}</span></div>
          <div><b style="color: #000000;">Guru Pengampu :</b> <span style="font-weight: bold; color: #000000;">${activeExam.value.teacher?.full_name || activeExam.value.teacher?.name || '-'}</span></div>
          <div><b style="color: #000000;">Nama Paket Ujian :</b> <span style="font-weight: bold; color: #000000;">${activeExam.value.title}</span></div>
        </td>
        <td width="50%" valign="top" style="padding: 6pt 10pt; font-size: 9pt; color: #000000; line-height: 1.5; border: none;">
          <div><b style="color: #000000;">Jenis Asesmen :</b> <span style="font-weight: 900; color: #000000;">${getExamTypeFullName(activeExam.value.exam_type)}</span></div>
          <div><b style="color: #000000;">KKM / KKTP :</b> <span style="font-weight: 900; color: #000000; background-color: #ccfbf1; padding: 1.5pt 6pt; border: 1.5pt solid #0f766e;">${activeExam.value.kkm}</span></div>
          <div><b style="color: #000000;">Bobot Penilaian :</b> <span style="font-weight: bold; color: #000000;">Objektif: ${activeExam.value.pg_weight}% | Uraian: ${activeExam.value.essay_weight}%</span></div>
          <div><b style="color: #000000;">Komposisi Soal :</b> <span style="font-weight: bold; color: #000000;">${activeExam.value.total_questions} Butir (${komposisiStr})</span></div>
        </td>
      </tr>
    </table>

    <!-- 4. TABEL CAPAIAN PER BENTUK SOAL (BORDER SOLID TEGAS) -->
    <table width="100%" border="1" cellspacing="0" cellpadding="4" style="border-collapse: collapse; border: 1.5pt solid #000000; margin-bottom: 8pt; width: 100%;">
      <thead>
        <tr style="background-color: #cbd5e1; color: #000000; text-transform: uppercase; font-size: 8.5pt; font-weight: 900; text-align: center;">
          <th rowspan="2" style="border: 1pt solid #000000; padding: 5pt 2pt; width: 22pt;">NO</th>
          <th rowspan="2" style="border: 1pt solid #000000; padding: 5pt 2pt; width: 65pt;">NISN</th>
          <th rowspan="2" style="border: 1pt solid #000000; padding: 5pt 6pt; text-align: left; min-width: 120pt;">NAMA SISWA</th>
          <th rowspan="2" style="border: 1pt solid #000000; padding: 5pt 2pt; width: 22pt;">L/P</th>
          ${thQTypes}
          <th rowspan="2" style="border: 1pt solid #000000; padding: 5pt 2pt; width: 42pt;">NILAI ASLI</th>
          <th rowspan="2" style="border: 1pt solid #000000; padding: 5pt 2pt; width: 42pt;">NILAI REM</th>
          <th rowspan="2" style="border: 1pt solid #000000; padding: 5pt 2pt; width: 45pt; background-color: #94a3b8; color: #000000; font-weight: 900;">NILAI AKHIR</th>
          <th rowspan="2" style="border: 1pt solid #000000; padding: 5pt 2pt; width: 60pt;">KETERANGAN</th>
        </tr>
        ${thQTypesSub ? `<tr>${thQTypesSub}</tr>` : ''}
      </thead>
      <tbody>
        ${rowsHtml}
      </tbody>
    </table>

    <!-- 5. REKAPITULASI KETUNTASAN KLASIKAL -->
    <div style="font-size: 9.5pt; font-weight: 900; text-transform: uppercase; color: #000000; margin-top: 8pt; margin-bottom: 4pt;">
      Rekapitulasi Ketuntasan Klasikal:
    </div>
    <table width="100%" border="1" cellspacing="0" cellpadding="5" style="border-collapse: collapse; border: 1.5pt solid #000000; margin-bottom: 10pt; width: 100%;">
      <tr>
        <td width="25%" style="border: 1pt solid #000000; background-color: #f1f5f9; padding: 5pt 8pt; font-size: 8.5pt;">
          <span style="color: #000000; font-size: 8pt; font-weight: bold; display: block;">Total Siswa Peserta</span>
          <b style="color: #000000; font-size: 10pt; font-weight: 900;">${printStats.value.participated} / ${printStats.value.total} Siswa</b>
        </td>
        <td width="25%" style="border: 1pt solid #000000; background-color: #f1f5f9; padding: 5pt 8pt; font-size: 8.5pt;">
          <span style="color: #000000; font-size: 8pt; font-weight: bold; display: block;">Tuntas (Murni + Rem)</span>
          <b style="color: #15803d; font-size: 10pt; font-weight: 900;">${printStats.value.totalPassed} Siswa (${printStats.value.passPercentage}%)</b>
        </td>
        <td width="25%" style="border: 1pt solid #000000; background-color: #f1f5f9; padding: 5pt 8pt; font-size: 8.5pt;">
          <span style="color: #000000; font-size: 8pt; font-weight: bold; display: block;">Perlu Remedial</span>
          <b style="color: #dc2626; font-size: 10pt; font-weight: 900;">${printStats.value.remedialCount} Siswa</b>
        </td>
        <td width="25%" style="border: 1pt solid #000000; background-color: #f1f5f9; padding: 5pt 8pt; font-size: 8.5pt;">
          <span style="color: #000000; font-size: 8pt; font-weight: bold; display: block;">Rata-rata / Tertinggi / Terendah</span>
          <b style="color: #000000; font-size: 10pt; font-weight: 900;">${printStats.value.avgScore} / ${printStats.value.maxScore} / ${printStats.value.minScore}</b>
        </td>
      </tr>
    </table>

    <!-- 6. LEMBAR TANDA TANGAN RESMI -->
    <table width="100%" border="0" cellpadding="0" cellspacing="0" style="border-collapse: collapse; border: none; margin-top: 10pt; width: 100%;">
      <tr>
        <td width="50%" align="center" valign="top" style="border: none; font-size: 9pt; color: #000000;">
          <div style="visibility: hidden; font-size: 9pt; margin-bottom: 2pt;">Ciomas, ${getPrintDateFormatted()}</div>
          <b style="color: #000000;">Mengetahui,</b><br>
          <span style="font-weight: bold; color: #000000;">Kepala MTs Al - Hasanah</span><br><br><br><br><br>
          <b style="text-decoration: underline; font-size: 10pt; color: #000000; font-weight: 900;">${schoolProfile.value?.principal_name || 'Kepala Madrasah'}</b>
        </td>
        <td width="50%" align="center" valign="top" style="border: none; font-size: 9pt; color: #000000;">
          <div style="font-size: 9pt; font-weight: bold; margin-bottom: 2pt; color: #000000;">Ciomas, ${getPrintDateFormatted()}</div>
          <b style="color: #000000;">Guru Pengampu,</b><br>
          <span style="font-weight: bold; color: #000000;">Mata Pelajaran ${activeExam.value.subject?.name || ''}</span><br><br><br><br><br>
          <b style="text-decoration: underline; font-size: 10pt; color: #000000; font-weight: 900;">${activeExam.value.teacher?.full_name || activeExam.value.teacher?.name || 'Guru Mata Pelajaran'}</b>
        </td>
      </tr>
    </table>
  </div>
</body>
</html>
  `;

  // 5. Kemas sebagai Dokumen MHTML (.doc) yang disematkan langsung (Single-File Multipart)
  try {
    const boundary = "----=_NextPart_SiakadMts_Document_" + Date.now();
    let mhtml = "";

    mhtml += "MIME-Version: 1.0\r\n";
    mhtml += `Content-Type: multipart/related; boundary="${boundary}"\r\n\r\n`;

    // Part 1: HTML Utama
    mhtml += `--${boundary}\r\n`;
    mhtml += "Content-Type: text/html; charset=utf-8\r\n";
    mhtml += "Content-Transfer-Encoding: 8bit\r\n\r\n";
    mhtml += wordHtml + "\r\n\r\n";

    // Part 2: Logo Madrasah Base64 (Dipetakan ke Content-Location: logo_madrasah.png)
    if (logoData && logoData.base64) {
      // Bungkus base64 string maksimal 76 karakter per baris sesuai standar RFC MIME
      const wrappedB64 = logoData.base64.replace(/(.{76})/g, "$1\r\n");
      mhtml += `--${boundary}\r\n`;
      mhtml += `Content-Type: ${logoData.mime || 'image/png'}\r\n`;
      mhtml += "Content-Transfer-Encoding: base64\r\n";
      mhtml += "Content-Location: logo_madrasah.png\r\n\r\n";
      mhtml += wrappedB64 + "\r\n\r\n";
    }

    mhtml += `--${boundary}--\r\n`;

    const blob = new Blob([mhtml], {
      type: 'application/msword;charset=utf-8'
    });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    const safeMapel = (activeExam.value.subject?.name || 'Mapel').replace(/[^a-zA-Z0-9_-]/g, '_');
    const safeKelas = (activeExam.value.class_room?.name || 'Kelas').replace(/[^a-zA-Z0-9_-]/g, '_');
    a.href = url;
    a.download = `Rekap_Nilai_${safeMapel}_${safeKelas}_${paperTag}.doc`;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
    toast.success(`Lembar rekap format ${paperTag} berhasil dikonversi dan diunduh ke Word (.doc)`);
  } catch (err) {
    console.error('Word export error:', err);
    toast.error('Gagal mengunduh file Word.');
  }
}
</script>

<style scoped>
@keyframes popIn {
  0% {
    opacity: 0;
    transform: scale(0.8);
  }
  70% {
    transform: scale(1.06);
  }
  100% {
    opacity: 1;
    transform: scale(1);
  }
}

@keyframes flashSaved {
  0% {
    background-color: rgba(16, 185, 129, 0.28);
  }
  100% {
    background-color: rgba(209, 250, 229, 0.75);
  }
}

.animate-pop-in {
  animation: popIn 0.26s cubic-bezier(0.16, 1, 0.3, 1) both;
}

.animate-flash-saved {
  animation: flashSaved 0.6s ease-out both;
}
</style>
