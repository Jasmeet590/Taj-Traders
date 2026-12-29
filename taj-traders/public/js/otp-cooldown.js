(() => {
  const key = 'taj-otp-resend-after';
  let fallback = 0;

  window.createOtpCooldown = (send, resend) => {
    const sendLabel = send.textContent;
    const resendLabel = resend.textContent;
    let ready = false;
    let busy = false;

    const deadline = () => {
      try { return Number(sessionStorage.getItem(key)) || fallback; }
      catch (_) { return fallback; }
    };
    const render = () => {
      const seconds = Math.max(0, Math.ceil((deadline() - Date.now()) / 1000));
      send.disabled = !ready || busy || seconds > 0;
      resend.disabled = busy || seconds > 0;
      send.textContent = seconds ? `${sendLabel} (${seconds}s)` : sendLabel;
      resend.textContent = seconds ? `${resendLabel} (${seconds}s)` : resendLabel;
    };
    const start = () => {
      fallback = Date.now() + 30000;
      try { sessionStorage.setItem(key, String(fallback)); } catch (_) {}
      render();
    };
    setInterval(render, 250);
    render();
    return {
      start,
      active: () => deadline() > Date.now(),
      setReady(value) { ready = value; render(); },
      setBusy(value) { busy = value; render(); },
    };
  };
})();
