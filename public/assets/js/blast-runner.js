// AJAX live chunking blast runner with ETA, throughput telemetry, filtering & log management
(function () {
  let isRunning = false;
  let isPaused = false;
  let startTime = null;
  let countdownTimer = null;

  const btnStart = document.getElementById('btnStartBlast');
  const btnPause = document.getElementById('btnPauseBlast');
  const btnStop = document.getElementById('btnStopBlast');
  const btnClearLog = document.getElementById('btnClearLog');
  const btnCopyLog = document.getElementById('btnCopyLog');

  const filterAll = document.getElementById('filterAll');
  const filterSuccess = document.getElementById('filterSuccess');
  const filterError = document.getElementById('filterError');

  const progressBar = document.getElementById('blastProgressBar');
  const percentText = document.getElementById('blastPercentText');
  const etaText = document.getElementById('blastEtaText');
  const rateText = document.getElementById('blastRateText');
  const logCountBadge = document.getElementById('logCountBadge');
  const statusBadge = document.getElementById('blastStatusBadge');
  const logBox = document.getElementById('blastLogBox');

  const statTotal = document.getElementById('statTotal');
  const statPending = document.getElementById('statPending');
  const statSent = document.getElementById('statSent');
  const statFailed = document.getElementById('statFailed');

  const config = window.BLAST_CONFIG || {
    campaignId: null,
    batchSize: 15,
    delayMs: 2000,
    initialPending: 0,
    initialSent: 0,
    initialFailed: 0,
    initialTotal: 0
  };

  let totalCount = config.initialTotal;
  let pendingCount = config.initialPending;
  let sentCount = config.initialSent;
  let failedCount = config.initialFailed;
  let currentFilter = 'all';

  updateProgress();

  function escapeHtml(str) {
    if (!str) return '';
    return str
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function updateLogCount() {
    if (!logBox || !logCountBadge) return;
    const count = logBox.querySelectorAll('.log-line').length;
    logCountBadge.innerText = count + ' baris';
  }

  function appendLog(type, text) {
    if (!logBox) return;
    const now = new Date();
    const timeStr = '[' + now.toTimeString().split(' ')[0] + ']';
    const div = document.createElement('div');
    div.className = 'log-line log-' + (type || 'info');
    div.dataset.type = type || 'info';

    let badgeClass = 'bg-info text-dark';
    let badgeText = 'INFO';
    if (type === 'success') {
      badgeClass = 'bg-success';
      badgeText = 'OK';
    } else if (type === 'error') {
      badgeClass = 'bg-danger';
      badgeText = 'ERR';
    } else if (type === 'warn') {
      badgeClass = 'bg-warning text-dark';
      badgeText = 'WARN';
    }

    div.innerHTML = '<span class="log-time">' + timeStr + '</span>' +
      '<span class="badge ' + badgeClass + ' log-badge">' + badgeText + '</span>' +
      '<span>' + escapeHtml(text) + '</span>';

    if (currentFilter !== 'all' && currentFilter !== type) {
      div.style.display = 'none';
    }

    logBox.appendChild(div);
    logBox.scrollTop = logBox.scrollHeight;
    updateLogCount();
  }

  function updateProgress() {
    const done = sentCount + failedCount;
    let pct = 0;
    if (totalCount > 0) {
      pct = Math.min(100, Math.round((done / totalCount) * 100));
    }
    if (progressBar) progressBar.style.width = pct + '%';
    if (percentText) percentText.innerText = pct + '%';

    if (statTotal) statTotal.innerText = Number(totalCount).toLocaleString();
    if (statPending) statPending.innerText = Number(pendingCount).toLocaleString();
    if (statSent) statSent.innerText = Number(sentCount).toLocaleString();
    if (statFailed) statFailed.innerText = Number(failedCount).toLocaleString();

    if (isRunning && !countdownTimer && pendingCount > 0 && startTime) {
      const elapsedSeconds = (Date.now() - startTime) / 1000;
      const processedNow = (sentCount + failedCount) - (config.initialSent + config.initialFailed);
      if (processedNow > 0 && elapsedSeconds > 0) {
        const ratePerSec = processedNow / elapsedSeconds;
        const ratePerMin = Math.round(ratePerSec * 60);
        const unitLabel = config.unitLabel || 'email';
        if (rateText) rateText.innerText = ratePerMin + ' ' + unitLabel + '/mnt';

        const remainingSec = Math.round(pendingCount / ratePerSec);
        if (remainingSec < 60) {
          if (etaText) etaText.innerText = 'ETA: ~' + remainingSec + ' dtk';
        } else {
          const mins = Math.floor(remainingSec / 60);
          const secs = remainingSec % 60;
          if (etaText) etaText.innerText = 'ETA: ~' + mins + ' mnt ' + secs + ' dtk';
        }
      }
    } else if (pendingCount === 0 && !countdownTimer) {
      if (etaText) etaText.innerText = 'ETA: Selesai';
    }
  }

  function getNext0010UTC() {
    const now = new Date();
    const target = new Date(Date.UTC(
      now.getUTCFullYear(),
      now.getUTCMonth(),
      now.getUTCDate() + 1,
      0, 10, 0, 0
    ));
    return target.getTime();
  }

  function startLimitCountdown() {
    if (countdownTimer) clearInterval(countdownTimer);

    const targetTime = getNext0010UTC();

    if (statusBadge) {
      statusBadge.className = 'badge bg-warning text-dark';
      statusBadge.innerText = 'SMTP Limit - Dijeda';
    }

    appendLog('warn', 'SMTP limit tercapai. Blast dijeda otomatis. Akan lanjut besok pukul 00:10 UTC.');

    function tick() {
      const remainingMs = targetTime - Date.now();

      if (remainingMs <= 0) {
        clearInterval(countdownTimer);
        countdownTimer = null;
        appendLog('info', 'Waktu jeda selesai (00:10 UTC). Melanjutkan blasting secara otomatis...');
        if (statusBadge) {
          statusBadge.className = 'badge bg-success';
          statusBadge.innerText = 'Blasting...';
        }
        executeBatch();
        return;
      }

      const totalSec = Math.floor(remainingMs / 1000);
      const hours = Math.floor(totalSec / 3600);
      const mins = Math.floor((totalSec % 3600) / 60);
      const secs = totalSec % 60;

      const pad = n => String(n).padStart(2, '0');
      const timeStr = pad(hours) + ':' + pad(mins) + ':' + pad(secs);

      if (etaText) {
        etaText.innerText = 'Auto-resume: ' + timeStr + ' (00:10 UTC)';
      }
    }

    tick();
    countdownTimer = setInterval(tick, 1000);
  }

  // Filter Buttons
  function applyFilter(filter) {
    currentFilter = filter;
    [filterAll, filterSuccess, filterError].forEach(btn => {
      if (btn) btn.classList.remove('active', 'text-white');
    });
    if (filter === 'all' && filterAll) filterAll.classList.add('active', 'text-white');
    if (filter === 'success' && filterSuccess) filterSuccess.classList.add('active', 'text-white');
    if (filter === 'error' && filterError) filterError.classList.add('active', 'text-white');

    if (logBox) {
      logBox.querySelectorAll('.log-line').forEach(line => {
        if (filter === 'all') {
          line.style.display = 'flex';
        } else {
          line.style.display = line.dataset.type === filter ? 'flex' : 'none';
        }
      });
    }
  }

  if (filterAll) filterAll.addEventListener('click', () => applyFilter('all'));
  if (filterSuccess) filterSuccess.addEventListener('click', () => applyFilter('success'));
  if (filterError) filterError.addEventListener('click', () => applyFilter('error'));

  // Copy Log to Clipboard
  if (btnCopyLog) {
    btnCopyLog.addEventListener('click', function () {
      if (!logBox) return;
      const lines = [];
      logBox.querySelectorAll('.log-line').forEach(line => {
        lines.push(line.innerText.replace(/\s+/g, ' ').trim());
      });
      navigator.clipboard.writeText(lines.join('\n')).then(() => {
        Swal.fire({
          toast: true,
          position: 'top-end',
          icon: 'success',
          title: 'Log disalin ke clipboard!',
          showConfirmButton: false,
          timer: 2000,
          background: getComputedStyle(document.documentElement).getPropertyValue('--surface').trim() || '#0b1120',
          color: getComputedStyle(document.documentElement).getPropertyValue('--text-primary').trim() || '#f1f5f9'
        });
      });
    });
  }

  // Clear Log
  if (btnClearLog) {
    btnClearLog.addEventListener('click', function () {
      logBox.innerHTML = '';
      appendLog('info', 'Log konsol dibersihkan.');
    });
  }

  // Start Blast
  if (btnStart) {
    btnStart.addEventListener('click', function () {
      if (pendingCount <= 0) {
        Swal.fire({
          icon: 'info',
          title: 'Antrean Kosong',
          text: 'Tidak ada email antrean yang menunggu untuk dikirim.',
          confirmButtonColor: '#3b82f6',
          background: getComputedStyle(document.documentElement).getPropertyValue('--surface').trim() || '#0b1120',
          color: getComputedStyle(document.documentElement).getPropertyValue('--text-primary').trim() || '#f1f5f9'
        });
        return;
      }

      if (countdownTimer) {
        clearInterval(countdownTimer);
        countdownTimer = null;
      }

      isRunning = true;
      isPaused = false;
      startTime = Date.now();

      btnStart.style.display = 'none';
      btnPause.style.display = 'inline-flex';
      btnStop.style.display = 'inline-flex';

      if (statusBadge) {
        statusBadge.className = 'badge bg-success';
        statusBadge.innerText = 'Blasting...';
      }

      appendLog('info', 'Memulai pengiriman batch (Ukuran: ' + config.batchSize + ', Jeda: ' + (config.delayMs / 1000) + 's)...');
      executeBatch();
    });
  }

  // Pause Blast
  if (btnPause) {
    btnPause.addEventListener('click', function () {
      if (countdownTimer) {
        clearInterval(countdownTimer);
        countdownTimer = null;
      }

      if (isPaused) {
        isPaused = false;
        btnPause.innerHTML = '<i class="bi bi-pause-fill me-1"></i> Jeda';
        if (statusBadge) {
          statusBadge.className = 'badge bg-success';
          statusBadge.innerText = 'Blasting...';
        }
        appendLog('warn', 'Pengiriman dilanjutkan...');
        executeBatch();
      } else {
        isPaused = true;
        btnPause.innerHTML = '<i class="bi bi-play-fill me-1"></i> Lanjut';
        if (statusBadge) {
          statusBadge.className = 'badge bg-warning text-dark';
          statusBadge.innerText = 'Dijeda';
        }
        appendLog('warn', 'Pengiriman dijeda sementara.');
      }
    });
  }

  // Stop Blast
  if (btnStop) {
    btnStop.addEventListener('click', function () {
      isRunning = false;
      isPaused = false;
      if (countdownTimer) {
        clearInterval(countdownTimer);
        countdownTimer = null;
      }
      btnStart.style.display = 'inline-flex';
      btnPause.style.display = 'none';
      btnStop.style.display = 'none';
      btnPause.innerHTML = '<i class="bi bi-pause-fill me-1"></i> Jeda';
      if (statusBadge) {
        statusBadge.className = 'badge bg-secondary';
        statusBadge.innerText = 'Dihentikan';
      }
      appendLog('error', 'Pengiriman dihentikan oleh pengguna.');
    });
  }

  function executeBatch() {
    if (!isRunning || isPaused) return;

    const payload = new URLSearchParams();
    if (config.campaignId) {
      payload.append('campaign_id', config.campaignId);
    }
    payload.append('batch_size', config.batchSize);

    fetch(config.endpointUrl || 'ajax/send_batch.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: payload.toString()
    })
      .then(res => res.json())
      .then(data => {
        if (!isRunning) return;

        if (data.logs && Array.isArray(data.logs)) {
          data.logs.forEach(l => appendLog(l.type, l.text));
        }

        sentCount += data.sent || 0;
        failedCount += data.failed || 0;
        pendingCount = typeof data.remaining !== 'undefined' ? data.remaining : Math.max(0, pendingCount - (data.processed || 0));
        updateProgress();

        if (data.smtp_exhausted) {
          startLimitCountdown();
          return;
        }

        if (data.done || pendingCount <= 0) {
          isRunning = false;
          btnStart.style.display = 'inline-flex';
          btnPause.style.display = 'none';
          btnStop.style.display = 'none';
          if (statusBadge) {
            statusBadge.className = 'badge bg-primary';
            statusBadge.innerText = 'Selesai';
          }
          appendLog('success', 'Semua antrean email selesai diproses!');
          Swal.fire({
            icon: 'success',
            title: 'Selesai!',
            text: 'Semua email telah berhasil dikirim.',
            confirmButtonColor: '#3b82f6',
            background: getComputedStyle(document.documentElement).getPropertyValue('--surface').trim() || '#0b1120',
            color: getComputedStyle(document.documentElement).getPropertyValue('--text-primary').trim() || '#f1f5f9'
          });
          return;
        }

        let nextDelay = config.delayMs;
        if (config.minDelayMs && config.maxDelayMs && config.maxDelayMs >= config.minDelayMs) {
          nextDelay = Math.floor(Math.random() * (config.maxDelayMs - config.minDelayMs + 1)) + config.minDelayMs;
        }
        setTimeout(executeBatch, nextDelay);
      })
      .catch(err => {
        appendLog('error', 'Gagal memproses batch: ' + err.message);
        if (isRunning && !isPaused) {
          setTimeout(executeBatch, 5000);
        }
      });
  }
})();
