import { Chart } from 'chart.js';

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

let bottleneckChartInstance = null;

function renderVoiceReport(items, transcriptText) {
    const container = document.getElementById('report-result');
    if (!container) return;

    if (!Array.isArray(items) || items.length === 0) {
        container.innerHTML = `<p class="text-sm text-gray-600">Tidak ada tugas yang cocok untuk perintah: "${transcriptText}".</p>`;
        if (typeof renderDepartmentChart === 'function') {
            renderDepartmentChart([]);
        }
        return;
    }

    const isCompletedMode =
        items[0]?.is_completed_report == 1 ||
        String(items[0]?.status ?? '').toLowerCase() === 'completed';

    const labelJenisData = isCompletedMode ? 'tugas selesai' : 'tugas terlambat';
    const headerKolomAkhir = isCompletedMode ? 'Status' : 'Keterlambatan';

    const rowsHtml = items.map((row) => {
        const isRowCompleted =
            isCompletedMode || String(row.status ?? '').toLowerCase() === 'completed';

        const kolomAkhirHtml = isRowCompleted
            ? `<span class="inline-block px-2 py-0.5 text-xs font-semibold rounded bg-green-100 text-green-700">${row.status ?? 'completed'}</span>`
            : `<span class="font-semibold text-red-600">${row.days_late ?? 0} hari</span>`;

        return `
            <tr class="border-b">
                <td class="p-2">${row.employee_name ?? '-'}</td>
                <td class="p-2">${row.department ?? '-'}</td>
                <td class="p-2">${row.task_title ?? '-'}</td>
                <td class="p-2">${row.due_date ?? '-'}</td>
                <td class="p-2">${kolomAkhirHtml}</td>
            </tr>
        `;
    }).join('');

    container.innerHTML = `
        <div class="text-sm text-gray-700 mb-2">
            Menampilkan <strong>${items.length}</strong> ${labelJenisData} untuk perintah: "<em>${transcriptText}</em>"
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border text-sm">
                <thead class="bg-gray-100">
                    <tr>
                        <th class="p-2">Karyawan</th>
                        <th class="p-2">Divisi</th>
                        <th class="p-2">Judul Tugas</th>
                        <th class="p-2">Deadline</th>
                        <th class="p-2">${headerKolomAkhir}</th>
                    </tr>
                </thead>
                <tbody>${rowsHtml}</tbody>
            </table>
        </div>
    `;

    if (typeof renderDepartmentChart === 'function') {
        renderDepartmentChart(items);
    }
}

function renderDepartmentChart(items) {
    const canvas = document.getElementById('bottleneckChart');
    if (!canvas) return;

    const countByDept = {};
    items.forEach((item) => {
        const dept = item.department || 'Lainnya';
        countByDept[dept] = (countByDept[dept] || 0) + 1;
    });

    const labels = Object.keys(countByDept);
    const values = Object.values(countByDept);

    if (bottleneckChartInstance) {
        bottleneckChartInstance.destroy();
    }

    bottleneckChartInstance = new Chart(canvas.getContext('2d'), {
        type: 'bar',
        data: {
            labels,
            datasets: [
                {
                    label: 'Jumlah Task Terlambat',
                    data: values,
                    backgroundColor: '#ef4444',
                    borderWidth: 1,
                },
            ],
        },
        options: {
            responsive: true,
            scales: {
                y: { beginAtZero: true, ticks: { precision: 0 } },
            },
        },
    });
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

            renderVoiceReport(payload.results ?? [], transcript);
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
