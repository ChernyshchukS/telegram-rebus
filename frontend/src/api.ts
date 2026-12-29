type TelegramApp = { initData: string; ready(): void; close(): void }
export const telegram = (window as Window & { Telegram?: { WebApp: TelegramApp } }).Telegram?.WebApp
export type Puzzle = {
    completed: false;
    id: number;
    type: number;
    greeting: string;
    question: string;
    image: string | null
}
export type PuzzleState = Puzzle | { completed: true }
export type Result = { solved: true; message: string; sent: boolean; next: number | null }

export class ApiError extends Error {
    constructor(public status: number, message: string) {
        super(message)
    }
}

export async function request<T>(action: 'start' | 'answer' | 'next', id?: number, answer?: string): Promise<T> {
    const initData = telegram?.initData
    if (!initData) throw new Error('Откройте приложение через Telegram.')
    const response = await fetch('./api.php', {
        method: 'POST', headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({action, initData, id, answer})
    }).catch(() => {
        throw new Error('Проверьте подключение к интернету.')
    })
    const data = await response.json().catch(() => null)
    if (!response.ok || !data) throw new ApiError(response.status, data?.error || 'Сервис временно недоступен.')
    return data
}
