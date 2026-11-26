(function () {
    const CAPTCHA_LENGTH = 8;

    function randomCaptcha() {
        const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        let value = '';
        for (let i = 0; i < CAPTCHA_LENGTH; i += 1) {
            value += chars.charAt(Math.floor(Math.random() * chars.length));
        }
        return value;
    }

    function setCaptcha() {
        const captchaValue = randomCaptcha();
        const captchaSpan = document.getElementById('captchaCodigo');
        const captchaHidden = document.getElementById('captchaGenerada');

        if (captchaSpan) {
            captchaSpan.textContent = captchaValue;
        }

        if (captchaHidden) {
            captchaHidden.value = captchaValue;
        }

        const input = document.getElementById('captcha');
        if (input) {
            input.value = '';
        }

        return captchaValue;
    }

    function setError(message) {
        const element = document.getElementById('errorMensaje');
        if (!element) return;
        element.textContent = message || '';
    }

    async function consultarApi(cedula, captcha) {
        const payload = {
            cedula,
            captcha,
            captchaGenerada: document.getElementById('captchaGenerada')?.value || ''
        };

        const response = await fetch('api/consultar.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json; charset=utf-8'
            },
            body: JSON.stringify(payload)
        });

        let data;
        try {
            data = await response.json();
        } catch (error) {
            throw new Error('La API no respondió con un formato válido.');
        }

        if (!response.ok || !data.success) {
            throw new Error(data.message || 'No fue posible consultar la información.');
        }

        return data;
    }

    function guardarPersona(persona) {
        sessionStorage.setItem('credi10Persona', JSON.stringify(persona));
    }

    function renderResumen() {
        const persona = JSON.parse(sessionStorage.getItem('credi10Persona') || 'null');
        const validado = sessionStorage.getItem('credi10TokenValidado');
        if (!persona || !validado) {
            window.location.href = 'index.html';
            return;
        }

        const campos = {
            resumenNombre: persona.nombre,
            resumenCedula: persona.cedula,
            resumenMontoCupo: '$' + persona.valorMontoCupo,
            resumenValorTotal: '$' + persona.valorTotal,
            resumenTotalCupo: '$' + persona.valorTotalCupo,
            resumenDiaCorte: persona.diaCorte,
            resumenFecha: persona.fechaHoy,
            resumenResultado: persona.resultado
        };

        Object.keys(campos).forEach((id) => {
            const el = document.getElementById(id);
            if (el) el.textContent = campos[id];
        });
    }

    function onSearchSubmit(event) {
        event.preventDefault();
        const cedulaInput = document.getElementById('cedula');
        const captchaInput = document.getElementById('captcha');
        const boton = document.getElementById('btnBuscar');

        if (!cedulaInput || !captchaInput || !boton) {
            return;
        }

        const cedula = String(cedulaInput.value).trim();
        const captcha = String(captchaInput.value).trim();

        if (!/^\d{7,12}$/.test(cedula)) {
            setError('La cédula debe tener entre 7 y 12 dígitos.');
            return;
        }

        if (!captcha) {
            setError('Digite el código captcha para continuar.');
            return;
        }

        setError('');
        boton.disabled = true;
        boton.textContent = 'BUSCANDO...';

        consultarApi(cedula, captcha)
            .then((data) => {
                const persona = data.persona || data.data || {};
                guardarPersona(persona);
                sessionStorage.setItem('credi10TokenValidado', 'true');
                sessionStorage.setItem('credi10UltimaConsulta', JSON.stringify({
                    cedula,
                    fecha: new Date().toISOString()
                }));
                window.location.href = 'resumen.html';
            })
            .catch((error) => {
                setError(error.message || 'No fue posible consultar la información.');
                setCaptcha();
            })
            .finally(() => {
                boton.disabled = false;
                boton.innerHTML = `
                    <svg class="icono-buscar" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
                        <path d="M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001c.03.04.062.078.098.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1.007 1.007 0 0 0-.115-.1zM12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0z"/>
                    </svg>
                    BUSCAR`;
            });
    }

    function onConfirmacionLoad() {
        const persona = JSON.parse(sessionStorage.getItem('credi10Persona') || 'null');
        if (!persona) {
            window.location.href = 'index.html';
            return;
        }

        const telefono = document.getElementById('confirmacionTelefono');
        const email = document.getElementById('confirmacionEmail');
        const modalTelefono = document.getElementById('modalTelefono');

        if (telefono) telefono.textContent = persona.telefono;
        if (email) email.textContent = persona.email;
        if (modalTelefono) modalTelefono.textContent = persona.telefono;
    }

    function onValidarToken() {
        const persona = JSON.parse(sessionStorage.getItem('credi10Persona') || 'null');
        if (!persona) {
            window.location.href = 'index.html';
            return;
        }

        const tokenInput = document.getElementById('TokenUser');
        const errorToken = document.getElementById('errorToken');
        const token = tokenInput ? String(tokenInput.value).trim() : '';

        if (!/^\d{6,7}$/.test(token)) {
            if (errorToken) errorToken.textContent = 'El código debe contener 6 dígitos.';
            return;
        }

        if (errorToken) errorToken.textContent = '';
        sessionStorage.setItem('credi10TokenValidado', 'true');
        window.location.href = 'resumen.html';
    }

    document.addEventListener('DOMContentLoaded', () => {
        const cedulaInput = document.getElementById('cedula');
        const form = document.getElementById('formBuscarPersona');

        if (form) {
            form.addEventListener('submit', onSearchSubmit);
        }

        if (cedulaInput) {
            const preset = new URLSearchParams(window.location.search).get('cedula');
            if (preset) {
                cedulaInput.value = preset;
            } else if (!cedulaInput.value) {
                cedulaInput.value = '40991052';
            }
        }

        if (document.getElementById('confirmacionTelefono')) {
            onConfirmacionLoad();
        }

        if (document.getElementById('resumenNombre')) {
            renderResumen();
        }

        const botonValidarToken = document.getElementById('btnValidarToken');
        if (botonValidarToken) {
            botonValidarToken.addEventListener('click', onValidarToken);
        }

        const botonReintentar = document.getElementById('btnReintentar');
        if (botonReintentar) {
            botonReintentar.addEventListener('click', () => {
                sessionStorage.clear();
                window.location.href = 'index.html';
            });
        }

        setCaptcha();
    });
})();
