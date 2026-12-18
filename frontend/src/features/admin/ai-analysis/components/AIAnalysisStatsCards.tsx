import React from 'react';
import { StatCard } from '@/components/ui/StatCard';
import { Brain, Users, AlertTriangle, Cpu } from 'lucide-react';
import type { AIStatsOverview } from '../types/ai-analysis.types';

interface AIAnalysisStatsCardsProps {
    stats: AIStatsOverview | null;
    loading?: boolean;
}

export const AIAnalysisStatsCards: React.FC<AIAnalysisStatsCardsProps> = ({ stats, loading }) => {
    if (loading && !stats) {
        return (
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                {[1, 2, 3, 4].map(i => (
                    <div key={i} className="h-28 rounded-2xl bg-white/5 border border-white/10 animate-pulse" />
                ))}
            </div>
        );
    }

    const providerStatusColor =
        stats?.provider_name.toLowerCase().includes('gemini') ? 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20' :
        stats?.provider_name.toLowerCase().includes('openai') ? 'bg-cyan-500/10 text-cyan-400 border-cyan-500/20' :
        'bg-amber-500/10 text-amber-400 border-amber-500/20';

    return (
        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <StatCard
                title="Analyses IA Effectuées"
                value={stats ? stats.total_analyses.toString() : '0'}
                subtitle="Rapports pédagogiques archivés"
                icon={<Brain className="w-5 h-5 text-[#2F6BFF]" />}
                glow="primary"
            />
            <StatCard
                title="Étudiants Analysés"
                value={stats ? stats.students_analyzed.toString() : '0'}
                subtitle="Profils cognitifs évalués"
                icon={<Users className="w-5 h-5 text-[#06B6D4]" />}
                glow="accent"
            />
            <StatCard
                title="Attention Requise"
                value={stats ? stats.students_needing_attention.toString() : '0'}
                subtitle="Étudiants en difficulté ou décrochage"
                icon={<AlertTriangle className="w-5 h-5 text-[#EF4444]" />}
                glow="warning"
            />
            <div className="p-5 rounded-2xl bg-white dark:bg-[#1E293B]/70 border border-gray-100 dark:border-white/10 backdrop-blur-md shadow-sm flex flex-col justify-between">
                <div className="flex items-center justify-between">
                    <span className="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                        Moteur IA Déployé
                    </span>
                    <div className="p-2 rounded-xl bg-[#2F6BFF]/10 text-[#2F6BFF]">
                        <Cpu className="w-5 h-5" />
                    </div>
                </div>
                <div className="mt-2">
                    <div className="flex items-center gap-2">
                        <span className="text-base font-black text-gray-900 dark:text-white">
                            {stats?.provider_name ?? 'Inactif'}
                        </span>
                        <span className={`inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold border ${providerStatusColor}`}>
                            {stats?.provider_configured ? 'CONNECTÉ' : 'DÉTERMINISTE'}
                        </span>
                    </div>
                    <p className="text-xs text-gray-500 dark:text-gray-400 mt-0.5 truncate">
                        Modèle : {stats?.model_name ?? 'N/A'}
                    </p>
                </div>
            </div>
        </div>
    );
};
