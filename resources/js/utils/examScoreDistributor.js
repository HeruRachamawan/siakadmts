/**
 * Utilities for Kurikulum direct-score entry: given a target final exam score (0-100),
 * automatically populates every question's answer/score according to the teacher's
 * question types, keys, and weights so `ExamCorrectionController::gradeSubmissions`
 * computes the matching result and every question card appears cleanly filled.
 */

function clamp(val, min, max) {
  return Math.min(max, Math.max(min, val));
}

function round2(val) {
  return Math.round((Number(val) + Number.EPSILON) * 100) / 100;
}

function deterministicScoreKey(studentId, questionNumber) {
  const s = Number(studentId) || 1;
  const q = Number(questionNumber) || 1;
  return ((s * 2654435761 + q * 40503) >>> 0) % 104729;
}

export function normalizeCorrectAnswerForQuestion(q) {
  const raw = String(q?.correct_answer ?? '').trim();
  const type = q?.question_type || 'pg';

  if (!raw) return '';

  if (type === 'pg') {
    return raw.toUpperCase().slice(0, 1);
  }
  if (type === 'true_false' || type === 'agree_disagree') {
    return raw.toUpperCase();
  }
  if (type === 'pg_complex') {
    const upper = raw.toUpperCase();
    const parts = upper.includes(',')
      ? upper.split(',').map((s) => s.trim()).filter(Boolean)
      : upper.replace(/\s+/g, '').split('').filter(Boolean);
    return [...new Set(parts)].sort().join(',');
  }
  if (type === 'matching') {
    return raw.toUpperCase();
  }
  return raw;
}

export function getWrongAnswerForQuestion(q) {
  const correct = String(q?.correct_answer ?? '').trim();
  const type = q?.question_type || 'pg';

  if (type === 'pg') {
    const letters = ['A', 'B', 'C', 'D'];
    return letters.find((l) => l !== correct.toUpperCase()) || 'B';
  }
  if (type === 'true_false') {
    return correct.toUpperCase() === 'B' ? 'S' : 'B';
  }
  if (type === 'agree_disagree') {
    return correct.toUpperCase() === 'S' ? 'TS' : 'S';
  }
  if (type === 'pg_complex') {
    const letters = ['A', 'B', 'C', 'D'];
    const correctUpper = correct.toUpperCase();
    const wrongLetter = letters.find((l) => !correctUpper.includes(l));
    if (wrongLetter) return wrongLetter;
    // Fallback when all A-D are in the correct key: single letter differs from multi-select
    return correctUpper === 'A' ? 'B' : 'A';
  }
  if (type === 'matching') {
    return '1X';
  }
  if (type === 'short_answer') {
    return '-';
  }
  return 'X';
}

function hasUsableObjectiveKey(q) {
  return String(q?.correct_answer ?? '').trim() !== '';
}

function isAnswerCorrectClient(type, studentAns, correctAns) {
  if (correctAns === null || correctAns === undefined || studentAns === null || studentAns === undefined) {
    return false;
  }
  const cleanStudent = String(studentAns).trim();
  const cleanCorrect = String(correctAns).trim();
  if (!cleanStudent || !cleanCorrect) return false;

  if (type === 'pg' || type === 'true_false' || type === 'agree_disagree') {
    return cleanStudent.toUpperCase() === cleanCorrect.toUpperCase();
  }
  if (type === 'pg_complex') {
    const norm = (str) => {
      const upper = str.toUpperCase();
      const parts = upper.includes(',')
        ? upper.split(',').map((s) => s.trim()).filter(Boolean)
        : upper.replace(/\s+/g, '').split('').filter(Boolean);
      return [...new Set(parts)].sort().join(',');
    };
    return norm(cleanStudent) === norm(cleanCorrect);
  }
  if (type === 'matching') {
    const normPairs = (str) => str.toUpperCase().replace(/\s+/g, '').replace(/[-:;]/g, '')
      .split(',').filter(Boolean).sort().join(',');
    return normPairs(cleanStudent) === normPairs(cleanCorrect);
  }
  if (type === 'short_answer') {
    const stuNorm = cleanStudent.toLowerCase().replace(/\s+/g, ' ');
    return cleanCorrect.split(/[|/]/).some((syn) => syn.trim().toLowerCase().replace(/\s+/g, ' ') === stuNorm);
  }
  return cleanStudent.toUpperCase() === cleanCorrect.toUpperCase();
}

/**
 * Compute exact score breakdown using the same formula as ExamCorrectionController::gradeSubmissions.
 */
export function computeExamSubmissionScore(exam, questions, studentAnswers = {}, essayScores = {}) {
  const qs = Array.isArray(questions) ? questions : [];
  const pgQuestions = qs.filter((q) => q.question_type !== 'essay');
  const essayQuestions = qs.filter((q) => q.question_type === 'essay');

  const totalPgWeight = pgQuestions.reduce((sum, q) => sum + (Number(q.score_weight) || 0), 0) || 1;
  const totalEssayMax = essayQuestions.reduce((sum, q) => sum + (Number(q.score_weight) || 0), 0) || 1;

  let correctPgCount = 0;
  let wrongPgCount = 0;
  let earnedPgPoints = 0;

  for (const q of pgQuestions) {
    const qNum = String(q.question_number);
    const weight = Number(q.score_weight ?? 1);
    const stuAns = studentAnswers[qNum] ?? null;

    if (q.question_type === 'short_answer' || q.question_type === 'matching') {
      const eScore = essayScores[qNum];
      if (eScore !== null && eScore !== undefined && eScore !== '') {
        const val = clamp(Number(eScore) || 0, 0, weight);
        earnedPgPoints += val;
        if (val >= weight) correctPgCount += 1;
        else wrongPgCount += 1;
        continue;
      }
    }

    if (q.correct_answer !== null && q.correct_answer !== undefined && stuAns !== null && isAnswerCorrectClient(q.question_type, stuAns, q.correct_answer)) {
      correctPgCount += 1;
      earnedPgPoints += weight;
    } else {
      wrongPgCount += 1;
    }
  }

  const pgScore = pgQuestions.length > 0 ? round2((earnedPgPoints / totalPgWeight) * 100) : 100;

  let earnedEssayPoints = 0;
  let essayScore = 0;
  if (essayQuestions.length > 0) {
    for (const q of essayQuestions) {
      const qNum = String(q.question_number);
      const weight = Number(q.score_weight ?? 10);
      const score = Number(essayScores[qNum] ?? 0) || 0;
      earnedEssayPoints += Math.min(Math.max(0, score), weight);
    }
    essayScore = round2((earnedEssayPoints / totalEssayMax) * 100);
  }

  const pgWeightPct = Number(exam?.pg_weight ?? 70);
  const essayWeightPct = Number(exam?.essay_weight ?? 30);

  let totalScore = pgScore;
  if (essayQuestions.length > 0 && essayWeightPct > 0) {
    totalScore = round2(pgScore * (pgWeightPct / 100) + essayScore * (essayWeightPct / 100));
  }

  return {
    correctPgCount,
    wrongPgCount,
    pgScore,
    essayScore,
    totalScore,
  };
}

/**
 * Build a DP table mapping achievable scaled integer points -> array of picked indices.
 */
function buildAchievablePointSubsets(items, scale = 100) {
  const dp = new Map();
  dp.set(0, []);

  for (let idx = 0; idx < items.length; idx++) {
    const wScaled = Math.round((Number(items[idx].weight) || 0) * scale);
    if (wScaled <= 0) continue;
    const entries = Array.from(dp.entries());
    for (const [currW, picked] of entries) {
      const nextW = currW + wScaled;
      if (!dp.has(nextW)) {
        dp.set(nextW, [...picked, idx]);
        if (dp.size >= 4000) break;
      }
    }
    if (dp.size >= 4000) break;
  }
  return dp;
}

/**
 * Distribute manual points (matching / short_answer / essay) across questions
 * within [0, maxWeight] while adding gentle deterministic per-student variety.
 */
function distributePointsAcrossQuestions(questions, targetPoints, studentId, allowFractional = true) {
  const result = {};
  if (!questions.length) return result;

  const weights = questions.map((q) => Math.max(0, Number(q.score_weight ?? (q.question_type === 'essay' ? 10 : 2))));
  const totalMax = weights.reduce((a, b) => a + b, 0);
  const clampedTarget = clamp(targetPoints, 0, totalMax);

  if (totalMax <= 0) {
    questions.forEach((q) => { result[String(q.question_number)] = 0; });
    return result;
  }

  // Sort indices deterministically per student so remainder goes to varied questions
  const ordered = questions
    .map((q, i) => ({
      i,
      q,
      max: weights[i],
      seed: deterministicScoreKey(studentId, q.question_number),
    }))
    .sort((a, b) => a.seed - b.seed);

  const ratio = clampedTarget / totalMax;
  const allocated = new Array(questions.length).fill(0);

  // Start from proportional values with gentle +/- 15% deterministic variation when in mid-range
  let running = 0;
  for (let k = 0; k < ordered.length; k++) {
    const item = ordered[k];
    const jitter = ((item.seed % 31) - 15) / 100; // -0.15 .. +0.15
    const desiredRatio = clamp(ratio * (1 + jitter * (1 - Math.abs(2 * ratio - 1))), 0, 1);
    let val = item.max * desiredRatio;
    val = allowFractional ? round2(val) : Math.round(val);
    val = clamp(val, 0, item.max);
    allocated[item.i] = val;
    running = round2(running + val);
  }

  // Reconcile any difference between running sum and clampedTarget across questions
  let diff = round2(clampedTarget - running);
  for (let pass = 0; pass < 2 && Math.abs(diff) > 0.005; pass++) {
    for (let k = ordered.length - 1; k >= 0 && Math.abs(diff) > 0.005; k--) {
      const idx = ordered[k].i;
      const maxW = weights[idx];
      if (diff > 0 && allocated[idx] < maxW) {
        const add = Math.min(diff, round2(maxW - allocated[idx]));
        allocated[idx] = round2(allocated[idx] + add);
        diff = round2(diff - add);
      } else if (diff < 0 && allocated[idx] > 0) {
        const sub = Math.min(Math.abs(diff), allocated[idx]);
        allocated[idx] = round2(allocated[idx] - sub);
        diff = round2(diff + sub);
      }
    }
  }

  questions.forEach((q, idx) => {
    result[String(q.question_number)] = round2(clamp(allocated[idx], 0, weights[idx]));
  });

  return result;
}

/**
 * Automatically populate `student_answers` and `essay_scores` for all question types
 * on a student to match `targetScore` (0-100) as closely as mathematically possible.
 */
export function distributeTargetScoreToStudent(targetScore, student, exam, questions) {
  const qs = Array.isArray(questions) ? questions : [];
  const target = clamp(round2(Number(targetScore) || 0), 0, 100);
  const studentId = student?.id || 1;

  const pgQuestions = qs.filter((q) => q.question_type !== 'essay');
  const essayQuestions = qs.filter((q) => q.question_type === 'essay');

  const totalPgWeight = pgQuestions.reduce((sum, q) => sum + (Number(q.score_weight) || 0), 0) || 1;
  const totalEssayMax = essayQuestions.reduce((sum, q) => sum + (Number(q.score_weight) || 0), 0);

  const hasEssayWeight = essayQuestions.length > 0 && Number(exam?.essay_weight ?? 0) > 0 && totalEssayMax > 0;
  const pgWeightPct = hasEssayWeight ? Number(exam?.pg_weight ?? 70) : 100;
  const essayWeightPct = hasEssayWeight ? Number(exam?.essay_weight ?? 30) : 0;

  // Binary objective questions earn full weight iff answered matching key
  const binaryGradable = [];
  const manualObj = [];
  let missingKeyCount = 0;

  for (const q of pgQuestions) {
    if (q.question_type === 'short_answer' || q.question_type === 'matching') {
      manualObj.push({
        q,
        weight: Number(q.score_weight ?? (q.question_type === 'matching' ? 4 : 2)),
      });
    } else if (hasUsableObjectiveKey(q)) {
      binaryGradable.push({
        q,
        weight: Number(q.score_weight ?? 1),
        seed: deterministicScoreKey(studentId, q.question_number),
      });
    } else {
      missingKeyCount += 1;
    }
  }

  // Deterministic per-student order so selected correct/wrong questions vary naturally across students
  binaryGradable.sort((a, b) => a.seed - b.seed);

  const manualObjTotalWeight = manualObj.reduce((s, item) => s + item.weight, 0);
  const scale = 100;
  const dp = buildAchievablePointSubsets(binaryGradable, scale);

  let chosenBinaryIndices = new Set();
  let manualObjPointsTarget = 0;
  let essayPointsTarget = 0;

  if (hasEssayWeight) {
    // Pick achievable objective points where required essay score falls within [0, 100]
    // and stays as balanced as possible near target
    const desiredPgPoints = (target / 100) * totalPgWeight;
    let bestCandidate = null;

    for (const [bScaled, indices] of dp.entries()) {
      const bPoints = bScaled / scale;
      const minPgPts = bPoints;
      const maxPgPts = bPoints + manualObjTotalWeight;

      // Also check direct point around desiredPgPoints clamped to [minPgPts, maxPgPts]
      const candidatePgPts = clamp(desiredPgPoints, minPgPts, maxPgPts);
      const pgScore = pgQuestions.length > 0 ? (candidatePgPts / totalPgWeight) * 100 : 100;
      const reqEssayScore = (target - pgScore * (pgWeightPct / 100)) / (essayWeightPct / 100);

      // Compute achievable total score if reqEssayScore clamped to [0, 100]
      const clampedEssayScore = clamp(reqEssayScore, 0, 100);
      const achievedTotal = pgScore * (pgWeightPct / 100) + clampedEssayScore * (essayWeightPct / 100);
      const totalError = Math.abs(achievedTotal - target);
      const balancePenalty = Math.abs(pgScore - target) * 0.01;
      const rank = totalError * 1000 + balancePenalty;

      if (!bestCandidate || rank < bestCandidate.rank) {
        bestCandidate = {
          rank,
          indices,
          manualPts: round2(candidatePgPts - bPoints),
          essayPts: round2((clampedEssayScore / 100) * totalEssayMax),
        };
      }
    }

    if (bestCandidate) {
      chosenBinaryIndices = new Set(bestCandidate.indices);
      manualObjPointsTarget = bestCandidate.manualPts;
      essayPointsTarget = bestCandidate.essayPts;
    }
  } else {
    // No essay component: totalScore = pgScore
    const desiredPgPoints = (target / 100) * totalPgWeight;
    let bestCandidate = null;

    for (const [bScaled, indices] of dp.entries()) {
      const bPoints = bScaled / scale;
      const minPgPts = bPoints;
      const maxPgPts = bPoints + manualObjTotalWeight;
      const candidatePgPts = clamp(desiredPgPoints, minPgPts, maxPgPts);
      const pgScore = pgQuestions.length > 0 ? round2((candidatePgPts / totalPgWeight) * 100) : 100;
      const err = Math.abs(pgScore - target);
      // Slight preference for balanced objective vs manual score
      const manualSharePenalty = manualObjTotalWeight > 0
        ? Math.abs((candidatePgPts - bPoints) / manualObjTotalWeight - target / 100) * 0.01
        : 0;
      const rank = err * 1000 + manualSharePenalty;

      if (!bestCandidate || rank < bestCandidate.rank) {
        bestCandidate = {
          rank,
          indices,
          manualPts: round2(candidatePgPts - bPoints),
        };
      }
    }

    if (bestCandidate) {
      chosenBinaryIndices = new Set(bestCandidate.indices);
      manualObjPointsTarget = bestCandidate.manualPts;
    }
  }

  const studentAnswers = {};
  const essayScores = {};

  // 1. Fill binary objective questions (pg, pg_complex, true_false, agree_disagree)
  const correctQuestionNumbers = new Set();
  binaryGradable.forEach((item, idx) => {
    const qNum = String(item.q.question_number);
    if (chosenBinaryIndices.has(idx)) {
      correctQuestionNumbers.add(qNum);
      studentAnswers[qNum] = normalizeCorrectAnswerForQuestion(item.q);
    } else {
      studentAnswers[qNum] = getWrongAnswerForQuestion(item.q);
    }
  });

  // Ensure any binary objective questions lacking keys still show a filled card in Form Jawaban
  for (const q of pgQuestions) {
    const qNum = String(q.question_number);
    if (q.question_type !== 'short_answer' && q.question_type !== 'matching' && !(qNum in studentAnswers)) {
      studentAnswers[qNum] = getWrongAnswerForQuestion(q);
    }
  }

  // 2. Fill manual objective questions (matching & short_answer)
  if (manualObj.length > 0) {
    const manualDist = distributePointsAcrossQuestions(
      manualObj.map((m) => m.q),
      manualObjPointsTarget,
      studentId,
      true
    );
    for (const item of manualObj) {
      const q = item.q;
      const qNum = String(q.question_number);
      const assignedScore = manualDist[qNum] ?? 0;
      essayScores[qNum] = assignedScore;

      if (assignedScore >= item.weight && hasUsableObjectiveKey(q)) {
        studentAnswers[qNum] = normalizeCorrectAnswerForQuestion(q);
      } else if (assignedScore > 0 && q.question_type === 'matching') {
        const keyStr = String(q.correct_answer || '').trim();
        studentAnswers[qNum] = keyStr ? keyStr.split(',')[0].trim() : '1A';
      } else {
        studentAnswers[qNum] = getWrongAnswerForQuestion(q);
      }
    }
  }

  // 3. Fill essay questions
  if (essayQuestions.length > 0) {
    const essayDist = distributePointsAcrossQuestions(essayQuestions, essayPointsTarget, studentId, true);
    for (const q of essayQuestions) {
      const qNum = String(q.question_number);
      essayScores[qNum] = essayDist[qNum] ?? 0;
    }
  }

  const preview = computeExamSubmissionScore(exam, qs, studentAnswers, essayScores);
  return {
    student_answers: studentAnswers,
    essay_scores: essayScores,
    preview,
    diff: round2(preview.totalScore - target),
    missingKeyCount,
  };
}
