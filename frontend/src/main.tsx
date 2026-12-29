import {useEffect, useRef, useState, type FormEvent} from 'react'
import {createRoot} from 'react-dom/client'
import {request, telegram, ApiError, type Puzzle, type PuzzleState, type Result} from './api'
import './style.css'

function PuzzleContent({puzzle}: { puzzle: Puzzle }) {
    const [imageFailed, setImageFailed] = useState(false)
    const image = puzzle.image && /^[a-zA-Z0-9][a-zA-Z0-9_-]*(?:\.[a-zA-Z0-9_-]+)*\.(?:png|jpe?g|webp|gif|avif)$/i.test(puzzle.image)
        ? './images/puzzles/' + encodeURIComponent(puzzle.image) : null
    return <div className="puzzle">
        <p className="puzzle-question">{puzzle.question}</p>
        {image && (imageFailed
            ? <p className="error" role="status">Изображение не удалось загрузить.</p>
            :
            <img className="puzzle-image" src={image} alt="Изображение ребуса" onError={() => setImageFailed(true)}/>)}
    </div>
}

function App() {
    const [puzzle, setPuzzle] = useState<Puzzle>()
    const [initial, setInitial] = useState(true)
    const [allSolved, setAllSolved] = useState(false)
    const [stale, setStale] = useState(false)
    const [result, setResult] = useState<Result>()
    const [done, setDone] = useState('')
    const [error, setError] = useState('')
    const [busy, setBusy] = useState(false)
    const dialog = useRef<HTMLDialogElement>(null)
    const field = useRef<HTMLInputElement>(null)

    async function load(action: 'start' | 'next' = 'start') {
        setBusy(true)
        setError('')
        try {
            const item = await request<PuzzleState>(action)
            setInitial(action === 'start')
            setStale(false)
            setAllSolved(item.completed)
            setPuzzle(item.completed ? undefined : item)
            setDone(item.completed ? 'Все пароли найдены!' : '')
            setResult(undefined)
            if (field.current) field.current.value = ''
            window.scrollTo(0, 0)
        } catch (e) {
            setError((e as Error).message)
        } finally {
            setBusy(false)
        }
    }

    useEffect(() => {
        telegram?.ready();
        void load()
    }, [])
    useEffect(() => {
        if (result) dialog.current?.showModal()
    }, [result])

    async function submit(event: FormEvent) {
        event.preventDefault()
        if (busy || stale || !puzzle || !field.current) return
        setBusy(true)
        setError('')
        try {
            const reply = await request<Result>('answer', puzzle.id, field.current.value)
            field.current.value = ''
            setAllSolved(reply.next === null)
            setResult(reply)
        } catch (e) {
            setError((e as Error).message)
            if (e instanceof ApiError && e.status === 409) setStale(true)
            requestAnimationFrame(() => field.current?.select())
        } finally {
            setBusy(false)
        }
    }

    function finish(text: string) {
        setResult(undefined)
        setDone(text)
        setError('')
    }

    return <>
        <div className="brand"><span className="symbol" aria-hidden="true">✳</span> Приватное пространство</div>
        {done ? <section className="card success">
            <div className="check">✓</div>
            <h1>{done}</h1>
            <button disabled={busy}
                    onClick={() => load('next')}>{allSolved ? 'Проверить новые задания' : 'Продолжить'}</button>
            {error && <p className="error" role="alert">{error}</p>}
        </section> : puzzle ? <section className="card">
            <h1>{puzzle.id}. Мой секретный пароль</h1>
            <PuzzleContent key={puzzle.id + ":" + puzzle.image} puzzle={puzzle}/>
            <form onSubmit={submit}>
                <label htmlFor="answer">Код доступа</label>
                <input ref={field} id="answer" type="text" autoComplete="off" required
                       placeholder="Введите код" maxLength={255} readOnly={busy || stale}
                       aria-invalid={!!error} aria-describedby="error" onChange={() => {
                    if (!stale) setError('')
                }}/>
                <p id="error" role="alert" className="error" hidden={!error || !!result}>{error}</p>
                {stale ? <button type="button" disabled={busy} onClick={() => load('next')}>Открыть актуальное
                        задание</button> :
                    <button disabled={busy}>{busy ? 'Проверяем…' : initial ? 'Войти' : 'Проверить'}</button>}
            </form>
        </section> : <section className="card">
            {error ? <><p role="alert">{error}</p>
                <button onClick={() => load()}>Повторить</button>
            </> : 'Загружаем задание…'}
        </section>}
        {result && <dialog ref={dialog} className="card success" aria-labelledby="prompt"
                           onCancel={event => {
                               event.preventDefault();
                               if (!busy) finish(result.message)
                           }}>
            <div className="check" aria-hidden="true">✓</div>
            <h1 id="prompt">{result.message}</h1>
            {result.sent === false &&
                <p className="delivery">Не удалось отправить сообщение в Telegram. Проверь, что чат с ботом
                    запущен.</p>}
            {result.next && <p>Искать следующий пароль?</p>}
            {error && <p role="alert" className="error">{error}</p>}
            {result.next ? <div className="actions">
                <button className="secondary" disabled={busy} onClick={() => finish(result.message)}>Нет</button>
                <button disabled={busy} onClick={() => load('next')}>Да</button>
            </div> : <button onClick={() => finish('Все пароли найдены!')}>Завершить</button>}
        </dialog>}
    </>
}

createRoot(document.getElementById('root')!).render(<App/>)
