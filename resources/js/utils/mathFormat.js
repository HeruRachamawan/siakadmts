export const SUPERSCRIPT_MAP = {
  '0': '⁰', '1': '¹', '2': '²', '3': '³', '4': '⁴',
  '5': '⁵', '6': '⁶', '7': '⁷', '8': '⁸', '9': '⁹',
  '+': '⁺', '-': '⁻', '=': '⁼', '(': '⁽', ')': '⁾', 'n': 'ⁿ', 'i': 'ⁱ', 'o': 'ᵒ',
};

export const SUBSCRIPT_MAP = {
  '0': '₀', '1': '₁', '2': '₂', '3': '₃', '4': '₄',
  '5': '₅', '6': '₆', '7': '₇', '8': '₈', '9': '₉',
  '+': '₊', '-': '₋', '=': '₌', '(': '₍', ')': '₎',
};

const SUP_BACK_MAP = {
  '⁰': '0', '¹': '1', '²': '2', '³': '3', '⁴': '4',
  '⁵': '5', '⁶': '6', '⁷': '7', '⁸': '8', '⁹': '9',
  '⁺': '+', '⁻': '-', '⁼': '=', '⁽': '(', '⁾': ')', 'ⁿ': 'n', 'ⁱ': 'i', 'ᵒ': 'o',
};

const SUB_BACK_MAP = {
  '₀': '0', '₁': '1', '₂': '2', '₃': '3', '₄': '4',
  '₅': '5', '₆': '6', '₇': '7', '₈': '8', '₉': '9',
  '₊': '+', '₋': '-', '₌': '=', '₍': '(', '₎': ')',
};

export function toScriptChars(str, map) {
  const cleaned = String(str ?? '').trim();
  if (!cleaned) return '';
  let out = '';
  for (const ch of cleaned) {
    if (!map[ch]) return null;
    out += map[ch];
  }
  return out;
}

export function normalizeMathShorthandText(text) {
  let s = String(text ?? '');
  if (!s || (!s.includes('^') && !/sqrt/i.test(s))) return s;

  s = s.replace(/\^\{([^{}\s]{1,12})\}/g, (full, inner) => {
    const u = toScriptChars(inner, SUPERSCRIPT_MAP);
    return u !== null ? u : full;
  });

  s = s.replace(/(?<=[\p{L}\d)])\^(-?\d{1,3})\b/gu, (full, inner) => {
    const u = toScriptChars(inner, SUPERSCRIPT_MAP);
    return u !== null ? u : full;
  });

  s = s.replace(/(?<![a-zA-Z])sqrt\(\s*([^()<>]+?)\s*\)/gi, (_, inner) => {
    const t = String(inner ?? '').trim();
    if (!t) return _;
    return t.length > 1 && /[\s+\-*\/×÷:=]/.test(t) ? `√(${t})` : `√${t}`;
  });

  return s;
}

function escapeHtml(str) {
  return String(str ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
}

function sanitizeAllowedHtml(html) {
  return String(html ?? '')
    .replace(/<\s*(script|style|iframe|object|embed)[^>]*>[\s\S]*?<\s*\/\s*\1\s*>/gi, '')
    .replace(/\son[a-z]+\s*=\s*(?:"[^"]*"|'[^']*'|[^\s>]+)/gi, '')
    .replace(/javascript\s*:/gi, '');
}

function stripRedundantOuterParen(expr) {
  const t = String(expr ?? '').trim();
  if (t.length >= 2 && t[0] === '(' && t[t.length - 1] === ')') {
    let depth = 0;
    let closesAtEnd = true;
    for (let i = 0; i < t.length; i++) {
      if (t[i] === '(') depth++;
      else if (t[i] === ')') {
        depth--;
        if (depth === 0 && i < t.length - 1) {
          closesAtEnd = false;
          break;
        }
      }
    }
    if (closesAtEnd) {
      const inner = t.slice(1, -1);
      if (/[\s+\-*×÷:=√()]|[⁰¹²³⁴⁵⁶⁷⁸⁹⁺⁻]/u.test(inner)) {
        return inner.trim();
      }
    }
  }
  return t;
}

/**
 * Format question, option, or answer-key content into HTML matching print views:
 * stacked column vectors (.math-vec), stacked fractions (.math-frac),
 * vinculum square roots (.math-sqrt), and uniform sup/sub scripts.
 */
export function formatExamMathHtml(input, { plainText = false, resolveImageUrl = null } = {}) {
  const raw = String(input ?? '');
  if (!raw) return '';

  const baseHtml = plainText
    ? escapeHtml(raw).replace(/\r?\n/g, '<br />')
    : sanitizeAllowedHtml(raw);

  // Linear-time (ReDoS-free) patterns: every branch starts with a disjoint token (no nested quantifiers)
  const parenGroup = '\\([^()<>]*(?:\\([^()<>]*\\)[^()<>]*)*\\)';
  const mathSide = `(?:${parenGroup}|[\\p{L}\\d]*√(?:\\([^()<>]*\\)|[\\p{L}\\d]+[⁰¹²³⁴⁵⁶⁷⁸⁹⁺⁻ⁿ]*)|[\\p{L}\\d]+[⁰¹²³⁴⁵⁶⁷⁸⁹⁺⁻ⁿ]*|[⁰¹²³⁴⁵⁶⁷⁸⁹⁺⁻]+)`;
  const fracRegex = new RegExp(
    `(?<![\\p{L}\\d\\/.,°])(?<!No\\.\\s)(?<!no\\.\\s)(?<!Hal\\.\\s)(?<!TP\\s)(?<!Kelas\\s)(${mathSide})\\s*\\/\\s*(${mathSide})(?![\\p{L}\\d\\/.])`,
    'gu'
  );

  // Pass 1: Normalize shorthand, column vectors, stacked fractions, and [IMG:...] markers in text segments
  const parts = baseHtml.split(/(<[^>]+>)/g);
  for (let i = 0; i < parts.length; i++) {
    if (i % 2 === 1 || !parts[i]) continue;
    let seg = normalizeMathShorthandText(parts[i]);

    if (seg.includes(';')) {
      seg = seg.replace(/\(\s*(-?\d{1,4})\s*;\s*(-?\d{1,4})\s*\)/g, (_, x, y) => (
        `<span class="math-vec"><span class="math-vec-paren">(</span><span class="math-vec-col"><span>${x}</span><span>${y}</span></span><span class="math-vec-paren">)</span></span>`
      ));
    }

    if (seg.includes('/')) {
      seg = seg.replace(fracRegex, (full, numRaw, denRaw) => {
        const num = String(numRaw || '').trim();
        const den = String(denRaw || '').trim();
        if (!/[\d√⁰¹²³⁴⁵⁶⁷⁸⁹⁺⁻]/u.test(num + den)) {
          return full;
        }
        if (/^\d+$/.test(num) && /^\d+$/.test(den) && Number(num) >= 1900 && Number(den) >= 1900) {
          return full;
        }
        return `<span class="math-frac"><span class="math-frac-num">${stripRedundantOuterParen(num)}</span><span class="math-frac-den">${stripRedundantOuterParen(den)}</span></span>`;
      });
    }

    if (typeof resolveImageUrl === 'function' && seg.includes('[IMG:')) {
      seg = seg.replace(/\[IMG:(exam-questions\/[A-Za-z0-9_\-.]+\.(?:png|jpe?g|gif|webp))\]/gi, (_, imgPath) => {
        const url = resolveImageUrl(imgPath);
        return url ? `<img src="${escapeHtml(url)}" alt="Gambar Kunci" class="max-h-32 my-1 rounded border border-slate-200 object-contain" />` : '';
      });
    }

    parts[i] = seg;
  }

  let formatted = parts.join('');

  // Pass 2: Wrap square/cube roots with vinculum top bar using guaranteed O(n) single-pass scanner (skips tags & standalone (√))
  if (formatted.includes('√')) {
    const simpleSqrtTerm = /^[\p{L}\d]+(?:[⁰¹²³⁴⁵⁶⁷⁸⁹⁺⁻ⁿ]+|<sup>[^<>]*<\/sup>)*/u;
    let res = '';
    let idx = 0;
    const len = formatted.length;
    while (idx < len) {
      const ch = formatted[idx];
      if (ch === '<') {
        const closeTag = formatted.indexOf('>', idx);
        if (closeTag !== -1) {
          res += formatted.slice(idx, closeTag + 1);
          idx = closeTag + 1;
          continue;
        }
      }
      if (ch === '√') {
        const after = formatted.slice(idx + 1);
        if (after.startsWith('(')) {
          let depth = 0;
          let scan = idx + 1;
          let matchedEnd = -1;
          let invalidTag = false;
          while (scan < len) {
            const sc = formatted[scan];
            if (sc === '<') {
              const gt = formatted.indexOf('>', scan);
              if (gt === -1) {
                invalidTag = true;
                break;
              }
              const tagStr = formatted.slice(scan, gt + 1);
              if (!/^<\/?(?:sup|sub|b|i|u|strong|em)>$/i.test(tagStr)) {
                invalidTag = true;
                break;
              }
              scan = gt + 1;
              continue;
            }
            if (sc === '(') depth++;
            else if (sc === ')') {
              depth--;
              if (depth === 0) {
                matchedEnd = scan;
                break;
              }
            }
            scan++;
          }
          if (!invalidTag && matchedEnd !== -1) {
            const inner = formatted.slice(idx + 2, matchedEnd).trim();
            if (inner) {
              res += `<span class="math-sqrt"><span class="math-sqrt-sign">√</span><span class="math-sqrt-body">${inner}</span></span>`;
              idx = matchedEnd + 1;
              continue;
            }
          }
        } else {
          const m = simpleSqrtTerm.exec(after);
          if (m && m[0]) {
            res += `<span class="math-sqrt"><span class="math-sqrt-sign">√</span><span class="math-sqrt-body">${m[0]}</span></span>`;
            idx += 1 + m[0].length;
            continue;
          }
        }
      }
      res += ch;
      idx++;
    }
    formatted = res;
  }

  // Pass 3: Convert remaining Unicode superscript/subscript runs outside HTML tags to <sup>/<sub>
  const outParts = formatted.split(/(<[^>]+>)/g);
  for (let i = 0; i < outParts.length; i++) {
    if (i % 2 === 1 || !outParts[i]) continue;
    outParts[i] = outParts[i]
      .replace(/([⁰¹²³⁴⁵⁶⁷⁸⁹⁺⁻⁼⁽⁾ⁿⁱᵒ]+)/gu, (m) => `<sup>${Array.from(m, (c) => SUP_BACK_MAP[c] || c).join('')}</sup>`)
      .replace(/([₀₁₂₃₄₅₆₇₈₉₊₋₌₍₎]+)/gu, (m) => `<sub>${Array.from(m, (c) => SUB_BACK_MAP[c] || c).join('')}</sub>`);
  }

  return outParts.join('');
}
