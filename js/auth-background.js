// Subtle pointer parallax for the auth page background.
(function () {
    const background = document.querySelector(".auth-background");
    if (!background) return;

    const reducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)");
    const coarsePointer = window.matchMedia("(pointer: coarse)");

    const maxX = 18;
    const maxY = 14;
    const ease = 0.09;

    let targetX = 0;
    let targetY = 0;
    let currentX = 0;
    let currentY = 0;
    let frameId = null;

    const render = () => {
        currentX += (targetX - currentX) * ease;
        currentY += (targetY - currentY) * ease;

        background.style.transform =
            `translate3d(${currentX.toFixed(2)}px, ${currentY.toFixed(2)}px, 0) scale(1.04)`;

        if (Math.abs(targetX - currentX) > 0.05 || Math.abs(targetY - currentY) > 0.05) {
            frameId = requestAnimationFrame(render);
        } else {
            currentX = targetX;
            currentY = targetY;
            background.style.transform =
                `translate3d(${currentX.toFixed(2)}px, ${currentY.toFixed(2)}px, 0) scale(1.04)`;
            frameId = null;
        }
    };

    const requestRender = () => {
        if (frameId === null) frameId = requestAnimationFrame(render);
    };

    const handlePointerMove = (event) => {
        if (reducedMotion.matches) return;

        const strength = coarsePointer.matches ? 0.55 : 1;
        const x = event.clientX / window.innerWidth - 0.5;
        const y = event.clientY / window.innerHeight - 0.5;

        targetX = -x * maxX * strength;
        targetY = -y * maxY * strength;
        requestRender();
    };

    const reset = () => {
        targetX = 0;
        targetY = 0;
        requestRender();
    };

    const stop = () => {
        targetX = 0;
        targetY = 0;
        currentX = 0;
        currentY = 0;
        if (frameId !== null) {
            cancelAnimationFrame(frameId);
            frameId = null;
        }
        background.style.transform = "translate3d(0, 0, 0) scale(1.04)";
    };

    const handleMotionPreference = () => {
        if (reducedMotion.matches) stop();
    };

    window.addEventListener("pointermove", handlePointerMove, { passive: true });
    window.addEventListener("pointerleave", reset, { passive: true });
    window.addEventListener("blur", reset);
    if (reducedMotion.addEventListener) {
        reducedMotion.addEventListener("change", handleMotionPreference);
    } else if (reducedMotion.addListener) {
        reducedMotion.addListener(handleMotionPreference);
    }
})();
