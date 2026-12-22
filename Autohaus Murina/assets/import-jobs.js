const importForm = document.querySelector('#import-pending');
const importProgress = document.querySelector('#import-progress');

importForm.addEventListener('submit', async event => {
    event.preventDefault();
    const button = importForm.querySelector('button');
    button.disabled = true;
    const runLog = [];

    try {
        let more = true;
        while (more) {
            importProgress.textContent = [...runLog, 'Processing next image job…'].join('\n');
            const response = await fetch(window.location.href, {
                method: 'POST',
                headers: { Accept: 'application/json' },
                body: new URLSearchParams(new FormData(importForm)),
            });
            if (!response.ok || response.redirected) throw new Error('Import request failed');
            const result = await response.json();
            runLog.push(result.message);
            more = result.continue;
            if (more) await new Promise(resolve => setTimeout(resolve, 1000));
        }
        importProgress.textContent = [...runLog, 'Refresh status to see the updated table.'].join('\n');
    } catch {
        importProgress.textContent = [...runLog, 'Import stopped. Refresh status to check the jobs.'].join('\n');
    } finally {
        button.disabled = false;
    }
});
