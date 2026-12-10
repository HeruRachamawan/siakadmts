/**
 * Helpers for formatting question answer keys inside the Item Analysis Print Modal.
 */

function cleanAnswerText(raw) {
  if (raw === null || raw === undefined) return '';
  return String(raw)
    .replace(/<[^>]*>/g, ' ')
    .replace(/&nbsp;/gi, ' ')
    .replace(/\s+/g, ' ')
    .trim();
}

/**
 * Format compact label beneath narrow bar chart columns so long essay/short-answer
 * keys never overflow horizontally or wrap vertically across print borders.
 * @param {object} qa
 * @returns {string}
 */
export function formatAnalysisChartKey(qa) {
  const clean = cleanAnswerText(qa?.correct_answer);
  const type = qa?.question_type || '';

  if (type === 'essay') return 'Esai';
  if (!clean) return '-';
  if (type === 'short_answer') {
    return clean.length <= 5 ? clean : 'Isian';
  }
  if (type === 'matching') {
    const compact = clean.replace(/\s+/g, '');
    return compact.length <= 6 ? compact : 'Jodoh';
  }
  if (type === 'pg_complex') {
    const compact = clean.replace(/\s+/g, '');
    if (compact.length <= 6) return compact;
    const stripped = compact.replace(/,/g, '');
    return stripped.length <= 6 ? stripped : stripped.slice(0, 5) + '…';
  }

  return clean.length <= 6 ? clean : clean.slice(0, 5) + '…';
}

/**
 * Format readable key text for the item analysis summary table column.
 * @param {object} qa
 * @returns {string}
 */
export function formatAnalysisTableKey(qa) {
  const clean = cleanAnswerText(qa?.correct_answer);
  const type = qa?.question_type || '';

  if (!clean) {
    return type === 'essay' ? 'Rubrik Esai' : '-';
  }
  if (clean.length > 70) {
    return clean.slice(0, 67).trimEnd() + '…';
  }
  return clean;
}
