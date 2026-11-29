function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
}

function setStatus(message) {
    const statusEl = document.getElementById('voice-status');
    if (statusEl) statusEl.textContent = message;
}

function setTranscript(text) {
    const transcriptEl = document.getElementById('voice-transcript');
    if (transcriptEl) transcriptEl.textContent = text ? `"${text}"` : '';
}

function renderResultTable(results) {
    const wrapper = document.getElementById('voice-result');
    const table = document.getElementById('voice-result-table');
    if (!wrapper || !table) return;

    const thead = table.querySelector('thead');
    const tbody = table.querySelector('tbody');
    thead.innerHTML = '';
    tbody.innerHTML = '';

    if (!Array.isArray(results) || results.length === 0) {
        wrapper.classList.remove('hidden');
        tbody.innerHTML = '<tr><td class="py-2 text-gray-400">Tidak ada data yang cocok dengan perintah tersebut.</td></tr>';
        return;
    }

    const columns = Object.keys(results[0]);

    const headRow = document.createElement('tr');
    columns.forEach((col) => {
        const th = document.createElement('th');
        th.className = 'py-2 pr-4 text-left text-gray-500';
        th.textContent = col;
        headRow.appendChild(th);
    });
    thead.appendChild(headRow);

    results.forEach((row) => {
        const tr = document.createElement('tr');
        columns.forEach((col) => {
            const td = document.createElement('td');
            td.className = 'py-2 pr-4';
            td.textContent = row[col] ?? '-';
            tr.appendChild(td);
        });
        tbody.appendChild(tr);
    });

    wrapper.classList.remove('hidden');
}

async function sendTranscriptToServer(transcript) {
    setStatus('Mengirim perintah ke server...');

    const response = await fetch('/voice-query', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': getCsrfToken(),
        },
        body: JSON.stringify({ transcript }),
    });

    const payload = await response.json().catch(() => null);

    if (!response.ok) {
        const message = payload?.message ?? 'Gagal memproses perintah suara. Pastikan workflow n8n aktif.';
        throw new Error(message);
    }

    return payload;
}

export function initVoiceCommand() {
    const micBtn = document.getElementById('voice-mic-btn');
    if (!micBtn) return;

    const SpeechRecognitionImpl = window.SpeechRecognition || window.webkitSpeechRecognition;

    if (!SpeechRecognitionImpl) {
        setStatus('Browser Anda tidak mendukung Web Speech API. Gunakan Chrome/Edge terbaru.');
        micBtn.disabled = true;
        micBtn.classList.add('opacity-50', 'cursor-not-allowed');
        return;
    }

    const recognition = new SpeechRecognitionImpl();
    recognition.lang = 'id-ID';
    recognition.continuous = false;
    recognition.interimResults = false;
    recognition.maxAlternatives = 1;

    let isListening = false;

    recognition.addEventListener('start', () => {
        isListening = true;
        micBtn.classList.add('bg-red-600', 'animate-pulse');
        micBtn.classList.remove('bg-blue-600');
        setStatus('Mendengarkan... silakan ucapkan perintah Anda.');
        setTranscript('');
    });

    recognition.addEventListener('end', () => {
        isListening = false;
        micBtn.classList.remove('bg-red-600', 'animate-pulse');
        micBtn.classList.add('bg-blue-600');
    });

    recognition.addEventListener('error', (event) => {
        setStatus(`Terjadi kesalahan pengenalan suara: ${event.error}`);
    });

    recognition.addEventListener('result', async (event) => {
        const transcript = event.results[0][0].transcript;
        setTranscript(transcript);

        try {
            const payload = await sendTranscriptToServer(transcript);
            setStatus(`Perintah berhasil diproses. Intent: ${payload.parsed_intent ?? 'tidak diketahui'}.`);

            const intentEl = document.getElementById('voice-intent');
            if (intentEl) intentEl.textContent = payload.parsed_intent ?? '-';

            renderResultTable(payload.results ?? []);
        } catch (error) {
            setStatus(error.message);
        }
    });

    micBtn.addEventListener('click', () => {
        if (isListening) {
            recognition.stop();
            return;
        }

        try {
            recognition.start();
        } catch (error) {
            setStatus('Tidak dapat memulai perekaman suara. Coba lagi.');
        }
    });
}
