import { adminFetch } from '@/services/adminFetch'
import { storageService } from '@/services/storage.service'
import { mockAIAnalysisService } from './MockAIAnalysisService';
import type {
    StudentPedagogicalOverview,
    StudentPedagogicalDataSnapshot,
    AIAnalysisRecord,
    AIStatsOverview
} from '../types/ai-analysis.types';

export interface StudentPreviewResponse {
    pedagogical_data: StudentPedagogicalDataSnapshot;
    system_prompt_preview: string;
    provider_configured: boolean;
    provider_name: string;
    model_name: string;
}

class AIAnalysisService {
    private baseUrl = '/api/admin/ai';

    private getAuthHeaders(): HeadersInit {
        const token = storageService.getToken() || '';
        return {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'Authorization': `Bearer ${token}`
        };
    }

    async getStats(): Promise<AIStatsOverview> {
        try {
            const res = await adminFetch(`${this.baseUrl}/stats`, {
                headers: this.getAuthHeaders()
            });
            if (!res.ok) throw new Error(`HTTP error ${res.status}`);
            const data = await res.json();
            return data.data;
        } catch {
            return mockAIAnalysisService.getStats();
        }
    }

    async getStudents(filters?: { search?: string; status?: string }): Promise<StudentPedagogicalOverview[]> {
        try {
            const params = new URLSearchParams();
            if (filters?.search) params.append('q', filters.search);
            if (filters?.status) params.append('status', filters.status);

            const res = await adminFetch(`${this.baseUrl}/students?${params.toString()}`, {
                headers: this.getAuthHeaders()
            });
            if (!res.ok) throw new Error(`HTTP error ${res.status}`);
            const data = await res.json();
            return data.data;
        } catch {
            return mockAIAnalysisService.getStudents(filters?.search, filters?.status);
        }
    }

    async getStudentPreview(studentId: number): Promise<StudentPreviewResponse> {
        try {
            const res = await adminFetch(`${this.baseUrl}/students/${studentId}/preview`, {
                headers: this.getAuthHeaders()
            });
            if (!res.ok) throw new Error(`HTTP error ${res.status}`);
            const data = await res.json();
            return data.data;
        } catch {
            return mockAIAnalysisService.getStudentPreview(studentId);
        }
    }

    async triggerAnalysis(studentId: number, options?: { forceMock?: boolean }): Promise<AIAnalysisRecord> {
        if (options?.forceMock) {
            return mockAIAnalysisService.analyzeStudent(studentId, true);
        }

        try {
            const res = await adminFetch(`${this.baseUrl}/students/${studentId}/analyze`, {
                method: 'POST',
                headers: this.getAuthHeaders(),
                body: JSON.stringify(options || {})
            });
            if (!res.ok) throw new Error(`HTTP error ${res.status}`);
            const data = await res.json();
            return data.data;
        } catch {
            return mockAIAnalysisService.analyzeStudent(studentId, options?.forceMock);
        }
    }

    async getStudentHistory(studentId: number): Promise<AIAnalysisRecord[]> {
        try {
            const res = await adminFetch(`${this.baseUrl}/students/${studentId}/history`, {
                headers: this.getAuthHeaders()
            });
            if (!res.ok) throw new Error(`HTTP error ${res.status}`);
            const data = await res.json();
            return data.data;
        } catch {
            return mockAIAnalysisService.getStudentHistory(studentId);
        }
    }

    async getAnalysis(analysisId: number): Promise<AIAnalysisRecord | null> {
        try {
            const res = await adminFetch(`${this.baseUrl}/analyses/${analysisId}`, {
                headers: this.getAuthHeaders()
            });
            if (!res.ok) throw new Error(`HTTP error ${res.status}`);
            const data = await res.json();
            return data.data;
        } catch {
            return mockAIAnalysisService.getAnalysis(analysisId);
        }
    }

    async getAllAnalyses(): Promise<AIAnalysisRecord[]> {
        const stats = await this.getStats();
        return stats.latest_analyses || [];
    }
}

export const aiAnalysisService = new AIAnalysisService();
