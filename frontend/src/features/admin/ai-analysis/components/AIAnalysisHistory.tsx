import React from 'react';
import { History, Brain, Clock, ArrowRight } from 'lucide-react';
import type { AIAnalysisRecord } from '../types/ai-analysis.types';

interface AIAnalysisHistoryProps {
    history: AIAnalysisRecord[];
    selectedId?: number;
    onSelectRecord: (record: AIAnalysisRecord) => void;
    studentName?: string;
}

export const AIAnalysisHistory: React.FC<AIAnalysisHistoryProps> = ({
    history,
    selectedId,
    onSelectRecord,
    studentName
}) => {
    if (history.length === 0) {
        return (
            <div className="p-6 text-center text-gray-400 bg-white/5 rounded-2xl border border-white/10">
                <History className="w-8 h-8 mx-auto text-gray-400 mb-2 opacity-50" />
                <p className="text-xs">Aucun historique d'analyse disponible pour le moment.</p>
            </div>
        );
    }

    return (
        <div className="space-y-3">
            <div className="flex items-center justify-between">
                <h4 className="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 flex items-center gap-1.5">
                    <History className="w-4 h-4 text-indigo-400" />
                    Historique des Audits {studentName ? `(${studentName})` : ''}
                </h4>
                <span className="text-[11px] text-gray-400 font-semibold">{history.length} audit(s)</span>
            </div>

            <div className="space-y-2 max-h-[360px] overflow-y-auto pr-1">
                {history.map((record) => {
                    const isSelected = record.id === selectedId;
                    const date = new Date(record.created_at).toLocaleDateString('fr-FR', {
                        day: '2-digit',
                        month: 'short',
                        hour: '2-digit',
                        minute: '2-digit'
                    });

                    const confidencePercent = record.analysis
                        ? Math.round(record.analysis.confidence <= 1 ? record.analysis.confidence * 100 : record.analysis.confidence)
                        : 0;

                    return (
                        <div
                            key={record.id}
                            onClick={() => onSelectRecord(record)}
                            className={`p-3.5 rounded-xl border transition-all cursor-pointer flex items-center justify-between ${
                                isSelected
                                    ? 'bg-indigo-500/10 border-indigo-500/40 shadow-sm'
                                    : 'bg-white dark:bg-white/5 border-gray-100 dark:border-white/10 hover:border-indigo-500/20 hover:bg-gray-50 dark:hover:bg-white/10'
                            }`}
                        >
                            <div className="flex items-center gap-3">
                                <div className={`p-2 rounded-lg ${
                                    isSelected ? 'bg-indigo-500 text-white' : 'bg-gray-100 dark:bg-white/10 text-gray-600 dark:text-gray-300'
                                }`}>
                                    <Brain className="w-4 h-4" />
                                </div>
                                <div>
                                    <div className="flex items-center gap-2">
                                        <span className="text-xs font-bold text-gray-900 dark:text-white">
                                            {record.student_name}
                                        </span>
                                        {record.analysis && (
                                            <span className="text-[10px] px-1.5 py-0.5 rounded bg-gray-100 dark:bg-white/10 text-gray-500">
                                                {record.analysis.performance_level}
                                            </span>
                                        )}
                                    </div>
                                    <div className="flex items-center gap-2 text-[10px] text-gray-400 mt-0.5">
                                        <Clock className="w-3 h-3" />
                                        <span>{date}</span>
                                        <span>•</span>
                                        <span className="font-mono">{record.provider}</span>
                                    </div>
                                </div>
                            </div>

                            <div className="flex items-center gap-2">
                                <div className="text-right">
                                    <span className="text-xs font-black text-indigo-500">
                                        {confidencePercent}%
                                    </span>
                                    <span className="text-[9px] text-gray-400 block">confiance</span>
                                </div>
                                <ArrowRight className={`w-4 h-4 ${isSelected ? 'text-indigo-400' : 'text-gray-300'}`} />
                            </div>
                        </div>
                    );
                })}
            </div>
        </div>
    );
};
