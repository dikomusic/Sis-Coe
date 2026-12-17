// Small progressive enhancements. Every page works without JavaScript.
document.addEventListener('DOMContentLoaded', () => {
    // Ask before destructive submits: <form data-confirmar="¿Seguro?">
    document.querySelectorAll('form[data-confirmar]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (!window.confirm(form.dataset.confirmar)) e.preventDefault();
        });
    });

    // Step-by-step forms: <form data-pasos> with <section data-paso="1|2|3"> and
    // buttons [data-siguiente] / [data-atras]. Without JS all steps show at once.
    document.querySelectorAll('form[data-pasos]').forEach((form) => {
        const pasos = [...form.querySelectorAll('[data-paso]')];
        const indicadores = [...document.querySelectorAll('[data-indicador-paso]')];
        let actual = Number(form.dataset.pasoInicial || 1);
        const mostrar = () => {
            pasos.forEach((p) => { p.hidden = Number(p.dataset.paso) !== actual; });
            indicadores.forEach((li) => {
                const n = Number(li.dataset.indicadorPaso);
                li.toggleAttribute('aria-current', n === actual);
                if (n === actual) li.setAttribute('aria-current', 'step');
                li.classList.toggle('hecho', n < actual);
            });
            form.dispatchEvent(new CustomEvent('paso', { detail: actual }));
        };
        form.querySelectorAll('[data-siguiente]').forEach((b) => b.addEventListener('click', () => {
            const visibles = pasos.find((p) => Number(p.dataset.paso) === actual).querySelectorAll('input, select, textarea');
            for (const campo of visibles) { if (!campo.reportValidity()) return; }
            actual = Math.min(pasos.length, actual + 1); mostrar();
        }));
        form.querySelectorAll('[data-atras]').forEach((b) => b.addEventListener('click', () => { actual = Math.max(1, actual - 1); mostrar(); }));
        document.querySelectorAll('[data-solo-js]').forEach((el) => { el.hidden = false; });
        mostrar();
    });

    // Show only the parts that apply to the chosen option:
    // <input name="x" data-mostrar-grupo="g"> … <div data-grupo="g" data-para="v1 v2">
    document.querySelectorAll('[data-mostrar-grupo]').forEach((control) => {
        const grupo = control.dataset.mostrarGrupo;
        const aplicar = () => {
            const elegido = control.type === 'radio'
                ? document.querySelector(`[name="${control.name}"]:checked`)?.value
                : control.value;
            document.querySelectorAll(`[data-grupo="${grupo}"]`).forEach((el) => {
                const ve = el.dataset.para.split(' ').includes(elegido || '');
                el.hidden = !ve;
                el.querySelectorAll('input, select, textarea').forEach((c) => { c.disabled = !ve; });
            });
        };
        control.addEventListener('change', aplicar);
        if (control.type !== 'radio' || control.checked) aplicar();
    });

    // "Select all" checkbox: <input type=checkbox data-todos="name[]">
    document.querySelectorAll('[data-todos]').forEach((todos) => {
        const cajas = () => document.querySelectorAll(`input[name="${todos.dataset.todos}"]`);
        const contador = document.querySelector('[data-contador]');
        const contar = () => { if (contador) contador.textContent = [...cajas()].filter((c) => c.checked).length; };
        todos.addEventListener('change', () => { cajas().forEach((c) => { c.checked = todos.checked; }); contar(); });
        cajas().forEach((c) => c.addEventListener('change', contar));
        contar();
    });
});
