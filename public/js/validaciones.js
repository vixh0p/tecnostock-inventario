/**
 * TecnoStock - Validaciones inmediatas en cliente (JavaScript) e interactividad UI.
 * Todas las reglas criticas se repiten tambien en PHP (servidor).
 */

document.addEventListener('DOMContentLoaded', () => {
    inicializarTema();
    inicializarToast();
    inicializarFormularioLogin();
    inicializarFormularioProducto();
    inicializarFormularioMovimiento();
    inicializarFormularioCategoria();
    inicializarConfirmacionesEstado();
    inicializarModalKardex();
});

/* --------------------------------------------------------------------------
 * 1. Tema claro / oscuro persistente
 * -------------------------------------------------------------------------- */
function inicializarTema() {
    const btn = document.getElementById('btnToggleTheme');
    const icon = document.getElementById('themeIcon');
    if (!btn || !icon) return;

    const actualizarIcono = () => {
        const dark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
        icon.className = dark ? 'bi bi-sun-fill text-warning' : 'bi bi-moon-stars';
    };

    actualizarIcono();

    btn.addEventListener('click', () => {
        const actual = document.documentElement.getAttribute('data-bs-theme') || 'light';
        const siguiente = actual === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-bs-theme', siguiente);
        localStorage.setItem('tecnostock_theme', siguiente);
        actualizarIcono();
    });
}

/* --------------------------------------------------------------------------
 * 2. Toast flotante tras registrar movimientos
 * -------------------------------------------------------------------------- */
function inicializarToast() {
    const toastEl = document.getElementById('tsMovementToast');
    if (toastEl && window.bootstrap) {
        const toast = new bootstrap.Toast(toastEl);
        toast.show();
    }
}

/* --------------------------------------------------------------------------
 * Utilidad para marcar validez en campos Bootstrap
 * -------------------------------------------------------------------------- */
function marcarCampo(input, valido, mensaje = '') {
    if (!input) return true;
    input.classList.remove('is-valid', 'is-invalid');
    input.classList.add(valido ? 'is-valid' : 'is-invalid');

    const feedback = input.parentElement?.querySelector('.invalid-feedback')
        || input.closest('.mb-3, .col-md-4, .col-md-6, .col-12')?.querySelector('.invalid-feedback');
    if (feedback && mensaje) {
        feedback.textContent = mensaje;
    }
    return valido;
}

/* --------------------------------------------------------------------------
 * 3. Validacion inmediata de Login
 * -------------------------------------------------------------------------- */
function inicializarFormularioLogin() {
    const form = document.getElementById('formLogin');
    if (!form) return;

    const btnAuto = document.getElementById('btnAutoFillDemo');
    if (btnAuto) {
        btnAuto.addEventListener('click', () => {
            const correo = form.querySelector('#correo');
            const clave = form.querySelector('#clave');
            if (correo) correo.value = 'encargado@tecnostock.cl';
            if (clave) clave.value = 'Tecno2026*';
            if (correo) marcarCampo(correo, true);
            if (clave) marcarCampo(clave, true);
        });
    }

    form.addEventListener('submit', (e) => {
        const correo = form.querySelector('#correo');
        const clave = form.querySelector('#clave');
        let ok = true;

        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(correo.value.trim())) {
            ok = marcarCampo(correo, false, 'Ingresa un correo electronico valido.') && ok;
        } else {
            marcarCampo(correo, true);
        }

        if (clave.value.trim() === '') {
            ok = marcarCampo(clave, false, 'Ingresa tu contrasena.') && ok;
        } else {
            marcarCampo(clave, true);
        }

        if (!ok) {
            e.preventDefault();
            e.stopPropagation();
        }
    });
}

/* --------------------------------------------------------------------------
 * 4. Validacion inmediata de Productos (Crear / Editar)
 *    Reglas: codigo valido, nombre obligatorio, precio/stock/minimo >= 0
 * -------------------------------------------------------------------------- */
function inicializarFormularioProducto() {
    const form = document.getElementById('formProducto');
    if (!form) return;

    const codigo = form.querySelector('#codigo');
    const nombre = form.querySelector('#nombre');
    const categoria = form.querySelector('#id_categoria');
    const precio = form.querySelector('#precio');
    const stockActual = form.querySelector('#stock_actual');
    const stockMinimo = form.querySelector('#stock_minimo');

    if (codigo) {
        codigo.addEventListener('input', () => {
            codigo.value = codigo.value.toUpperCase().replace(/\s+/g, '');
        });
    }

    const validar = () => {
        let ok = true;

        if (!/^[A-Z0-9\-_]{2,30}$/.test(codigo.value.trim().toUpperCase())) {
            ok = marcarCampo(codigo, false, 'Usa 2 a 30 caracteres (letras, numeros o guiones, ej. TEC-001).') && ok;
        } else {
            marcarCampo(codigo, true);
        }

        if (nombre.value.trim().length < 2) {
            ok = marcarCampo(nombre, false, 'Ingresa el nombre del producto (minimo 2 caracteres).') && ok;
        } else {
            marcarCampo(nombre, true);
        }

        if (!categoria.value) {
            ok = marcarCampo(categoria, false, 'Selecciona una categoria.') && ok;
        } else {
            marcarCampo(categoria, true);
        }

        const valPrecio = parseFloat(precio.value);
        if (precio.value === '' || Number.isNaN(valPrecio) || valPrecio < 0) {
            ok = marcarCampo(precio, false, 'El precio no puede ser negativo.') && ok;
        } else {
            marcarCampo(precio, true);
        }

        const valStock = Number(stockActual.value);
        if (stockActual.value === '' || !Number.isInteger(valStock) || valStock < 0) {
            ok = marcarCampo(stockActual, false, 'El stock actual debe ser un entero mayor o igual a 0.') && ok;
        } else {
            marcarCampo(stockActual, true);
        }

        const valMin = Number(stockMinimo.value);
        if (stockMinimo.value === '' || !Number.isInteger(valMin) || valMin < 0) {
            ok = marcarCampo(stockMinimo, false, 'El stock minimo debe ser un entero mayor o igual a 0.') && ok;
        } else {
            marcarCampo(stockMinimo, true);
        }

        return ok;
    };

    [codigo, nombre, categoria, precio, stockActual, stockMinimo].forEach((el) => {
        if (el) el.addEventListener('blur', validar);
    });

    form.addEventListener('submit', (e) => {
        if (!validar()) {
            e.preventDefault();
            e.stopPropagation();
            const primerInvalido = form.querySelector('.is-invalid');
            if (primerInvalido) primerInvalido.focus();
        }
    });
}

/* --------------------------------------------------------------------------
 * 5. Validacion y vista previa en vivo de Movimientos (Entradas / Salidas)
 * -------------------------------------------------------------------------- */
function inicializarFormularioMovimiento() {
    const form = document.getElementById('formMovimiento');
    if (!form) return;

    const selectProd = form.querySelector('#id_producto');
    const selectTipo = form.querySelector('#tipo');
    const inputCant = form.querySelector('#cantidad');
    const previewBox = document.getElementById('tsStockPreview');
    const previewText = document.getElementById('tsStockPreviewText');

    const actualizarPreview = () => {
        if (!previewBox || !previewText || !selectProd) return;
        const opt = selectProd.options[selectProd.selectedIndex];
        if (!opt || !opt.value) {
            previewBox.classList.add('d-none');
            return;
        }

        const stockActual = parseInt(opt.dataset.stock || '0', 10);
        const stockMin = parseInt(opt.dataset.minimo || '0', 10);
        const cant = parseInt(inputCant.value || '0', 10);
        const tipo = selectTipo.value;

        previewBox.classList.remove('d-none', 'alert-info', 'alert-warning', 'alert-danger', 'alert-success');

        if (!Number.isInteger(cant) || cant <= 0) {
            previewBox.classList.add('alert-info');
            previewText.innerHTML = `Stock disponible: <strong>${stockActual} u.</strong> · Stock minimo: <strong>${stockMin} u.</strong>`;
            return;
        }

        const resultante = tipo === 'entrada' ? stockActual + cant : stockActual - cant;

        if (resultante < 0) {
            previewBox.classList.add('alert-danger');
            previewText.innerHTML = `<i class="bi bi-shield-exclamation me-1"></i><strong>Atencion:</strong> Stock actual ${stockActual} u. − salida ${cant} u. = <strong>${resultante} u.</strong> (El servidor bloqueara esta salida para no dejar stock negativo).`;
        } else if (resultante < stockMin) {
            previewBox.classList.add('alert-warning');
            previewText.innerHTML = `<i class="bi bi-exclamation-triangle-fill me-1"></i>Stock estimado: <strong>${stockActual} → ${resultante} u.</strong> (Activara alerta de <strong>stock bajo</strong>, minimo ${stockMin} u.).`;
        } else {
            previewBox.classList.add('alert-success');
            previewText.innerHTML = `<i class="bi bi-check-circle-fill me-1"></i>Stock estimado tras el movimiento: <strong>${stockActual} → ${resultante} u.</strong>`;
        }
    };

    [selectProd, selectTipo, inputCant].forEach((el) => {
        if (el) {
            el.addEventListener('change', actualizarPreview);
            el.addEventListener('input', actualizarPreview);
        }
    });
    actualizarPreview();

    form.addEventListener('submit', (e) => {
        let ok = true;

        if (!selectProd.value) {
            ok = marcarCampo(selectProd, false, 'Selecciona un producto activo.') && ok;
        } else {
            marcarCampo(selectProd, true);
        }

        const cant = Number(inputCant.value);
        if (inputCant.value === '' || !Number.isInteger(cant) || cant <= 0) {
            ok = marcarCampo(inputCant, false, 'La cantidad debe ser un entero mayor que cero.') && ok;
        } else {
            marcarCampo(inputCant, true);
        }

        if (!ok) {
            e.preventDefault();
            e.stopPropagation();
        }
    });
}

/* --------------------------------------------------------------------------
 * 6. Validacion simple de Categorias
 * -------------------------------------------------------------------------- */
function inicializarFormularioCategoria() {
    const form = document.getElementById('formCategoria');
    if (!form) return;

    form.addEventListener('submit', (e) => {
        const nombre = form.querySelector('#cat_nombre');
        if (nombre.value.trim().length < 2) {
            marcarCampo(nombre, false, 'Ingresa un nombre de categoria (minimo 2 caracteres).');
            e.preventDefault();
            e.stopPropagation();
        } else {
            marcarCampo(nombre, true);
        }
    });
}

/* --------------------------------------------------------------------------
 * 7. Confirmacion clara al desactivar (borrado logico)
 * -------------------------------------------------------------------------- */
function inicializarConfirmacionesEstado() {
    document.querySelectorAll('form[data-confirm-msg]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            const msg = form.getAttribute('data-confirm-msg');
            if (msg && !window.confirm(msg)) {
                e.preventDefault();
            }
        });
    });
}

/* --------------------------------------------------------------------------
 * 8. Modal de Kardex (historial rapido por producto sin salir del listado)
 * -------------------------------------------------------------------------- */
function inicializarModalKardex() {
    const modalEl = document.getElementById('modalKardex');
    if (!modalEl) return;

    const tituloEl = document.getElementById('kardexTitulo');
    const subtituloEl = document.getElementById('kardexSubtitulo');
    const bodyEl = document.getElementById('kardexBody');

    document.querySelectorAll('.btn-ver-kardex').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const id = btn.getAttribute('data-id');
            tituloEl.textContent = 'Cargando historial...';
            subtituloEl.textContent = '';
            bodyEl.innerHTML = '<div class="text-center py-4"><div class="spinner-border text-primary" role="status"></div></div>';

            const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
            modal.show();

            try {
                const resp = await fetch(`producto_kardex.php?id=${encodeURIComponent(id)}`, {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await resp.json();

                if (!resp.ok || !data.ok) {
                    bodyEl.innerHTML = `<div class="alert alert-danger mb-0">${escapeHtml(data.error || 'No se pudo cargar el Kardex.')}</div>`;
                    return;
                }

                const p = data.producto;
                tituloEl.textContent = `${p.codigo} · ${p.nombre}`;
                subtituloEl.textContent = `Stock actual: ${p.stock_actual} u. | Minimo: ${p.stock_minimo} u. | Estado: ${p.estado.toUpperCase()}`;

                if (!data.movimientos.length) {
                    bodyEl.innerHTML = '<div class="text-center text-body-secondary py-4">Este producto aun no tiene movimientos registrados.</div>';
                    return;
                }

                const rows = data.movimientos.map((m) => {
                    const badge = m.tipo === 'entrada'
                        ? '<span class="badge text-bg-success"><i class="bi bi-arrow-down-left me-1"></i>Entrada</span>'
                        : '<span class="badge text-bg-warning"><i class="bi bi-arrow-up-right me-1"></i>Salida</span>';
                    const signo = m.tipo === 'entrada' ? '+' : '-';
                    return `
                        <tr>
                            <td class="small text-nowrap">${escapeHtml(m.fecha_hora)}</td>
                            <td>${badge}</td>
                            <td class="fw-semibold text-end">${signo}${m.cantidad}</td>
                            <td class="small text-nowrap text-center">${m.stock_anterior} &rarr; <strong>${m.stock_resultante}</strong></td>
                            <td class="small">${escapeHtml(m.usuario_nombre)}</td>
                            <td class="small text-body-secondary">${escapeHtml(m.observacion)}</td>
                        </tr>`;
                }).join('');

                bodyEl.innerHTML = `
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Fecha</th>
                                    <th>Tipo</th>
                                    <th class="text-end">Cant.</th>
                                    <th class="text-center">Stock</th>
                                    <th>Responsable</th>
                                    <th>Observacion</th>
                                </tr>
                            </thead>
                            <tbody>${rows}</tbody>
                        </table>
                    </div>`;
            } catch (err) {
                bodyEl.innerHTML = '<div class="alert alert-danger mb-0">Error de red al consultar el historial.</div>';
            }
        });
    });
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = String(text ?? '');
    return div.innerHTML;
}
