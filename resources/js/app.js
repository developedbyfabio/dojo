import confetti from 'canvas-confetti';

window.confetti = confetti;

/**
 * Efeitos de acerto/erro do Dojo. Chamados pelo wrapper Alpine do ExercisePlay
 * quando o Livewire dispara o evento `resultado-exercicio`.
 *
 * - Confete no acerto (sempre).
 * - Som curto via Web Audio (osciladores, sem arquivos), silenciável e
 *   persistido em localStorage.
 */
window.dojoEffects = {
    muteKey: 'dojo-muted',

    isMuted() {
        return localStorage.getItem(this.muteKey) === '1';
    },

    toggleMute() {
        const novo = !this.isMuted();
        localStorage.setItem(this.muteKey, novo ? '1' : '0');
        return novo;
    },

    success() {
        this.burst();
        this.beep([523.25, 659.25, 783.99], 0.09); // dó-mi-sol subindo
    },

    error() {
        this.beep([196.0, 155.56], 0.12); // duas notas descendo, curtinhas
    },

    levelUp() {
        // Fogos: várias rajadas ao longo de ~1s.
        const fim = Date.now() + 1000;
        const cores = ['#6366f1', '#f59e0b', '#10b981', '#ec4899', '#38bdf8'];
        const tick = () => {
            confetti({
                particleCount: 40,
                spread: 100,
                startVelocity: 55,
                origin: { x: Math.random(), y: Math.random() * 0.4 + 0.1 },
                colors: cores,
                zIndex: 9999,
            });
            if (Date.now() < fim) requestAnimationFrame(tick);
        };
        tick();
        this.beep([523.25, 659.25, 783.99, 1046.5], 0.12); // acorde subindo até a oitava
    },

    burst() {
        const comum = { spread: 70, startVelocity: 45, ticks: 120, zIndex: 9999 };
        confetti({ ...comum, particleCount: 90, origin: { x: 0.5, y: 0.2 } });
        confetti({ ...comum, particleCount: 40, angle: 60, origin: { x: 0, y: 0.3 } });
        confetti({ ...comum, particleCount: 40, angle: 120, origin: { x: 1, y: 0.3 } });
    },

    beep(freqs, dur) {
        if (this.isMuted()) return;
        try {
            const Ctx = window.AudioContext || window.webkitAudioContext;
            if (!Ctx) return;
            const ctx = new Ctx();
            let t = ctx.currentTime;
            freqs.forEach((f) => {
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.value = f;
                gain.gain.setValueAtTime(0.0001, t);
                gain.gain.exponentialRampToValueAtTime(0.18, t + 0.01);
                gain.gain.exponentialRampToValueAtTime(0.0001, t + dur);
                osc.connect(gain).connect(ctx.destination);
                osc.start(t);
                osc.stop(t + dur);
                t += dur;
            });
            // fecha o contexto depois do último som
            setTimeout(() => ctx.close(), (freqs.length * dur + 0.1) * 1000);
        } catch (e) {
            // som é opcional; nunca deixa quebrar a UI
        }
    },
};
