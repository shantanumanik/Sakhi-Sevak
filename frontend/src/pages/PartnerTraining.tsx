import React, { useState, useEffect } from 'react';
import { useNavigate } from 'react-router-dom';
import {
  ArrowLeft,
  Award,
  CheckCircle2,
  Clock,
  Play,
  HelpCircle,
  X,
  AlertCircle,
  Sparkles,
  BookOpen,
} from 'lucide-react';
import { apiClient } from '../api/client';

export interface TrainingModule {
  id: number;
  title: string;
  slug: string;
  description?: string;
  thumbnail_url?: string;
  video_url: string;
  duration_minutes: number;
  quiz_questions_count: number;
  quiz_questions: Array<{
    question: string;
    options: string[];
    correct_index: number;
    explanation?: string;
  }>;
  passing_score: number;
  order: number;
  is_mandatory: boolean;
  is_watched: boolean;
  quiz_score?: number | null;
  quiz_passed: boolean;
  completed_at?: string | null;
}

export const PartnerTraining: React.FC = () => {
  const navigate = useNavigate();
  const [modules, setModules] = useState<TrainingModule[]>([]);
  const [summary, setSummary] = useState<any>(null);
  const [loading, setLoading] = useState<boolean>(true);

  // Active Video Modal
  const [activeVideoModule, setActiveVideoModule] = useState<TrainingModule | null>(null);

  // Active Quiz Modal
  const [activeQuizModule, setActiveQuizModule] = useState<TrainingModule | null>(null);
  const [userAnswers, setUserAnswers] = useState<Record<number, number>>({});
  const [quizResult, setQuizResult] = useState<any | null>(null);
  const [submittingQuiz, setSubmittingQuiz] = useState<boolean>(false);

  const fetchModules = async () => {
    try {
      setLoading(true);
      const res = await apiClient.get('/provider/training/modules');
      setModules(res.data.modules || []);
      setSummary(res.data.summary || null);
    } catch (err) {
      console.error('Failed to load training modules', err);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchModules();
  }, []);

  const handleMarkVideoComplete = async (mod: TrainingModule) => {
    try {
      await apiClient.post(`/provider/training/modules/${mod.id}/complete-video`);
      await fetchModules();
      setActiveVideoModule(null);
      // Auto-open quiz if not yet passed
      if (!mod.quiz_passed) {
        setUserAnswers({});
        setQuizResult(null);
        setActiveQuizModule(mod);
      }
    } catch (err) {
      console.error('Failed to complete video', err);
    }
  };

  const handleQuizSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!activeQuizModule) return;

    setSubmittingQuiz(true);
    try {
      const res = await apiClient.post(`/provider/training/modules/${activeQuizModule.id}/submit-quiz`, {
        answers: userAnswers,
      });

      setQuizResult(res.data);
      await fetchModules();
    } catch (err) {
      console.error('Quiz submission error', err);
    } finally {
      setSubmittingQuiz(false);
    }
  };

  return (
    <div
      className="w-full max-w-md mx-auto px-4 pb-28 pt-safe-screen"
      style={{ paddingTop: 'calc(env(safe-area-inset-top, 36px) + 14px)' }}
    >
      {/* Top Header */}
      <div className="flex items-center justify-between mb-4">
        <button
          onClick={() => navigate('/provider/dashboard')}
          className="w-9 h-9 rounded-full bg-slate-100 flex items-center justify-center text-slate-700 cursor-pointer border-none"
        >
          <ArrowLeft size={18} />
        </button>
        <h1 className="text-base font-extrabold text-[#0A2540] m-0 text-center flex-1">
          Partner Academy & LMS
        </h1>
        <div className="w-9" />
      </div>

      {/* Certification Overview Card */}
      {summary && (
        <div
          className={`rounded-3xl p-5 mb-5 text-white shadow-lg ${
            summary.is_certified
              ? 'bg-gradient-to-br from-emerald-600 via-teal-600 to-emerald-800'
              : 'bg-gradient-to-br from-[#0A2540] via-[#0D5CA8] to-blue-900'
          }`}
        >
          <div className="flex items-start justify-between gap-3 mb-3">
            <div>
              <div className="flex items-center gap-1.5 text-xs font-bold opacity-90 mb-1">
                <Sparkles size={14} /> Professional Skill Certification
              </div>
              <h2 className="text-lg font-black tracking-tight">
                {summary.is_certified ? 'Certified Sakhi Partner 🏅' : 'Skill Certification In Progress'}
              </h2>
            </div>
            <div className="w-12 h-12 rounded-2xl bg-white/20 backdrop-blur-md flex items-center justify-center text-2xl shrink-0">
              {summary.is_certified ? '🏆' : '📚'}
            </div>
          </div>

          <p className="text-xs opacity-85 leading-relaxed mb-4">
            {summary.is_certified
              ? `Congratulations ${summary.partner_name}! Your skills are fully verified. Certificate: ${summary.certificate_number}`
              : 'Complete all mandatory video lessons and pass the short quizzes to unlock verified pro status and boost booking dispatch priority.'}
          </p>

          <div className="bg-black/20 rounded-2xl p-3 flex items-center justify-between text-xs font-bold">
            <div>
              Mandatory Modules: {summary.mandatory_passed} / {summary.mandatory_total}
            </div>
            <div className="text-amber-300">
              {summary.mandatory_passed >= summary.mandatory_total ? '100% Passed' : 'In Progress'}
            </div>
          </div>
        </div>
      )}

      {/* Modules List */}
      <div className="space-y-4">
        <h3 className="text-sm font-extrabold text-[#0A2540] flex items-center gap-2">
          <BookOpen size={16} className="text-[#0D5CA8]" /> Training Curriculum ({modules.length} Lessons)
        </h3>

        {loading ? (
          <div className="py-12 text-center text-slate-400 text-xs">Loading training modules...</div>
        ) : (
          modules.map((mod, idx) => {
            const isCompleted = mod.is_watched && mod.quiz_passed;

            return (
              <div
                key={mod.id}
                className="bg-white rounded-3xl p-4 border border-slate-200/90 shadow-sm space-y-3"
              >
                <div className="flex items-start gap-3">
                  <div className="relative w-20 h-20 rounded-2xl overflow-hidden bg-slate-100 shrink-0 border border-slate-200">
                    <img
                      src={
                        mod.thumbnail_url ||
                        'https://images.unsplash.com/photo-1581578731548-c64695cc6952?w=800&auto=format&fit=crop&q=60'
                      }
                      alt={mod.title}
                      className="w-full h-full object-cover"
                    />
                    <div className="absolute inset-0 bg-black/30 flex items-center justify-center text-white">
                      <Play size={20} className="fill-white" />
                    </div>
                  </div>

                  <div className="flex-1 min-w-0">
                    <div className="flex items-center gap-1.5 mb-1">
                      <span className="text-[10px] font-bold text-slate-400">Lesson {idx + 1}</span>
                      {mod.is_mandatory && (
                        <span className="text-[9.5px] font-bold px-1.5 py-0.2 rounded bg-amber-100 text-amber-800">
                          Mandatory
                        </span>
                      )}
                      {isCompleted && (
                        <span className="text-[9.5px] font-bold px-1.5 py-0.2 rounded bg-emerald-100 text-emerald-700 flex items-center gap-0.5 ml-auto">
                          <CheckCircle2 size={10} /> Certified
                        </span>
                      )}
                    </div>

                    <h4 className="text-xs font-black text-[#0A2540] line-clamp-2 leading-tight mb-1">
                      {mod.title}
                    </h4>

                    <div className="flex items-center gap-3 text-[11px] text-slate-500 font-medium">
                      <span className="flex items-center gap-1">
                        <Clock size={11} /> {mod.duration_minutes} mins
                      </span>
                      <span className="flex items-center gap-1">
                        <HelpCircle size={11} /> {mod.quiz_questions_count} Questions
                      </span>
                    </div>
                  </div>
                </div>

                <p className="text-xs text-slate-500 line-clamp-2 leading-relaxed">
                  {mod.description}
                </p>

                {/* Actions */}
                <div className="grid grid-cols-2 gap-2 pt-1 border-t border-slate-100">
                  <button
                    onClick={() => setActiveVideoModule(mod)}
                    className="flex items-center justify-center gap-1.5 py-2.5 px-3 rounded-xl bg-blue-50 text-[#0D5CA8] font-bold text-xs border border-blue-200 cursor-pointer"
                  >
                    <Play size={13} className="fill-[#0D5CA8]" /> {mod.is_watched ? 'Re-watch' : 'Watch Video'}
                  </button>

                  <button
                    onClick={() => {
                      setUserAnswers({});
                      setQuizResult(null);
                      setActiveQuizModule(mod);
                    }}
                    className={`flex items-center justify-center gap-1.5 py-2.5 px-3 rounded-xl font-bold text-xs border cursor-pointer ${
                      mod.quiz_passed
                        ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                        : 'bg-[#0D5CA8] text-white border-transparent'
                    }`}
                  >
                    <Award size={13} /> {mod.quiz_passed ? `Passed (${mod.quiz_score}%)` : 'Take Quiz'}
                  </button>
                </div>
              </div>
            );
          })
        )}
      </div>

      {/* Video Player Modal */}
      {activeVideoModule && (
        <div className="fixed inset-0 z-50 bg-slate-900/80 backdrop-blur-sm flex items-center justify-center p-4">
          <div className="bg-white rounded-3xl w-full max-w-lg overflow-hidden shadow-2xl flex flex-col max-h-[90vh]">
            <div className="p-4 bg-[#0A2540] text-white flex items-center justify-between">
              <div>
                <span className="text-[10px] uppercase font-bold text-blue-200">Video Lesson</span>
                <h3 className="text-sm font-extrabold m-0 text-white truncate max-w-[280px]">
                  {activeVideoModule.title}
                </h3>
              </div>
              <button
                onClick={() => setActiveVideoModule(null)}
                className="w-8 h-8 rounded-full bg-white/10 text-white flex items-center justify-center cursor-pointer border-none"
              >
                <X size={16} />
              </button>
            </div>

            <div className="aspect-video w-full bg-black">
              <iframe
                src={activeVideoModule.video_url}
                title={activeVideoModule.title}
                className="w-full h-full border-none"
                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                allowFullScreen
              />
            </div>

            <div className="p-4 space-y-3">
              <p className="text-xs text-slate-600 leading-relaxed m-0">
                {activeVideoModule.description}
              </p>

              <button
                onClick={() => handleMarkVideoComplete(activeVideoModule)}
                className="w-full py-3 bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs rounded-2xl shadow cursor-pointer border-none flex items-center justify-center gap-2"
              >
                <CheckCircle2 size={16} /> Complete Video &amp; Start Quiz
              </button>
            </div>
          </div>
        </div>
      )}

      {/* Quiz Modal */}
      {activeQuizModule && (
        <div className="fixed inset-0 z-50 bg-slate-900/80 backdrop-blur-sm flex items-center justify-center p-4">
          <div className="bg-white rounded-3xl w-full max-w-lg overflow-hidden shadow-2xl flex flex-col max-h-[90vh]">
            <div className="p-4 bg-[#0A2540] text-white flex items-center justify-between">
              <div>
                <span className="text-[10px] uppercase font-bold text-blue-200">Certification Quiz</span>
                <h3 className="text-sm font-extrabold m-0 text-white truncate max-w-[280px]">
                  {activeQuizModule.title}
                </h3>
              </div>
              <button
                onClick={() => setActiveQuizModule(null)}
                className="w-8 h-8 rounded-full bg-white/10 text-white flex items-center justify-center cursor-pointer border-none"
              >
                <X size={16} />
              </button>
            </div>

            <div className="p-5 overflow-y-auto flex-1 space-y-6">
              {quizResult ? (
                <div className="text-center space-y-4">
                  <div
                    className={`w-16 h-16 rounded-full flex items-center justify-center mx-auto text-2xl ${
                      quizResult.passed ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700'
                    }`}
                  >
                    {quizResult.passed ? '🎉' : '❌'}
                  </div>

                  <h3 className="text-base font-black text-[#0A2540]">
                    {quizResult.passed ? 'Quiz Passed Successfully!' : 'Quiz Needs Retake'}
                  </h3>

                  <div className="text-sm font-bold text-slate-700">
                    Your Score: <span className={quizResult.passed ? 'text-emerald-600' : 'text-red-600'}>{quizResult.score}%</span> (Passing score: {quizResult.passing_score}%)
                  </div>

                  <div className="space-y-3 text-left">
                    {quizResult.evaluations?.map((ev: any, i: number) => (
                      <div
                        key={i}
                        className={`p-3 rounded-2xl border text-xs ${
                          ev.is_correct
                            ? 'bg-emerald-50 border-emerald-200 text-emerald-900'
                            : 'bg-red-50 border-red-200 text-red-900'
                        }`}
                      >
                        <div className="font-bold mb-1">
                          Q{i + 1}: {ev.question}
                        </div>
                        <div className="text-[11px] opacity-80">{ev.explanation}</div>
                      </div>
                    ))}
                  </div>

                  <button
                    onClick={() => {
                      if (quizResult.passed) {
                        setActiveQuizModule(null);
                      } else {
                        setQuizResult(null);
                        setUserAnswers({});
                      }
                    }}
                    className="w-full py-3 bg-[#0D5CA8] text-white font-extrabold text-xs rounded-2xl shadow border-none cursor-pointer"
                  >
                    {quizResult.passed ? 'Done' : 'Try Again'}
                  </button>
                </div>
              ) : (
                <form onSubmit={handleQuizSubmit} className="space-y-5">
                  <div className="text-xs text-slate-500 font-medium">
                    Answer all questions correctly. Minimum passing score is {activeQuizModule.passing_score}%.
                  </div>

                  {activeQuizModule.quiz_questions.map((q, qIndex) => (
                    <div key={qIndex} className="bg-slate-50 p-4 rounded-2xl border border-slate-200/80 space-y-2.5">
                      <div className="text-xs font-bold text-[#0A2540]">
                        {qIndex + 1}. {q.question}
                      </div>

                      <div className="space-y-1.5">
                        {q.options.map((opt, optIndex) => {
                          const isSelected = userAnswers[qIndex] === optIndex;
                          return (
                            <label
                              key={optIndex}
                              className={`flex items-center gap-2 p-2.5 rounded-xl text-xs font-medium border cursor-pointer transition ${
                                isSelected
                                  ? 'bg-blue-50 border-[#0D5CA8] text-[#0D5CA8] font-bold'
                                  : 'bg-white border-slate-200 text-slate-700'
                              }`}
                            >
                              <input
                                type="radio"
                                name={`q_${qIndex}`}
                                checked={isSelected}
                                onChange={() => setUserAnswers((prev) => ({ ...prev, [qIndex]: optIndex }))}
                                className="accent-[#0D5CA8]"
                              />
                              <span>{opt}</span>
                            </label>
                          );
                        })}
                      </div>
                    </div>
                  ))}

                  <button
                    type="submit"
                    disabled={submittingQuiz || Object.keys(userAnswers).length < activeQuizModule.quiz_questions.length}
                    className={`w-full py-3 font-extrabold text-xs rounded-2xl shadow border-none cursor-pointer ${
                      Object.keys(userAnswers).length >= activeQuizModule.quiz_questions.length
                        ? 'bg-[#0D5CA8] text-white'
                        : 'bg-slate-200 text-slate-400 cursor-not-allowed'
                    }`}
                  >
                    {submittingQuiz ? 'Evaluating Answers...' : 'Submit Quiz for Grading'}
                  </button>
                </form>
              )}
            </div>
          </div>
        </div>
      )}
    </div>
  );
};

export default PartnerTraining;
