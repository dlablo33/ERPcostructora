{{-- Configuración → Empresa → Facturación electrónica (CFDI 4.0): datos del emisor, CSD y PAC --}}
<style>
    .cfdi-card { margin-top: 28px; border-top: 2px solid #e9ecef; padding-top: 22px; }
    .cfdi-estado { display: flex; align-items: flex-start; gap: 12px; padding: 12px 14px; border-radius: 8px; margin-bottom: 18px; font-size: 13px; }
    .cfdi-estado.ok { background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; }
    .cfdi-estado.pend { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; }
    .cfdi-estado ul { margin: 4px 0 0 16px; padding: 0; }
    .cfdi-bloque { border: 1px solid #e5e7eb; border-radius: 8px; padding: 16px; margin-bottom: 16px; }
    .cfdi-bloque h4 { font-size: 14px; font-weight: 700; margin: 0 0 4px; color: #1f2937; }
    .cfdi-bloque .sub { font-size: 12px; color: #6b7280; margin-bottom: 12px; }
    .cfdi-dato { display: inline-flex; flex-direction: column; margin-right: 22px; margin-bottom: 8px; font-size: 13px; }
    .cfdi-dato span:first-child { font-size: 11px; color: #6b7280; text-transform: uppercase; letter-spacing: .03em; }
    .cfdi-chip { display: inline-block; font-size: 11px; padding: 2px 8px; border-radius: 999px; background: #eef2ff; color: #3730a3; margin-left: 6px; }
    .cfdi-chip.warn { background: #fef3c7; color: #92400e; }
    .cfdi-chip.bad { background: #fee2e2; color: #991b1b; }
    .cfdi-chip.good { background: #dcfce7; color: #166534; }
    .cfdi-pasos { list-style: none; padding: 0; margin: 12px 0 0; font-size: 13px; }
    .cfdi-pasos li { display: flex; gap: 10px; padding: 8px 0; border-bottom: 1px solid #f3f4f6; }
    .cfdi-pasos li i { margin-top: 2px; }
    .cfdi-err { color: #b91c1c; font-size: 12px; margin-top: 4px; }
    .cfdi-amb label { display: inline-flex; align-items: center; gap: 6px; margin-right: 18px; font-weight: 500; cursor: pointer; }
</style>

<div class="cfdi-card" x-data="emisorCfdi()" x-init="cargar()">
    <div class="section-title"><i class="fas fa-file-invoice"></i> Facturación electrónica (CFDI 4.0)</div>
    <div class="section-description">Lo que la empresa necesita para timbrar y cancelar facturas: datos fiscales del emisor, Certificado de Sello Digital (CSD) y cuenta del PAC.</div>

    <template x-if="cargando"><div style="padding:16px;color:#6b7280;"><i class="fas fa-spinner fa-spin"></i> Cargando…</div></template>

    <template x-if="!cargando">
        <div>
            <template x-if="emisores.length > 1">
                <div class="form-group" style="max-width:420px;">
                    <label>Emisor</label>
                    <select class="form-control" x-model.number="emisorId" @change="cargar()">
                        <template x-for="e in emisores" :key="e.id"><option :value="e.id" x-text="e.rfc + ' — ' + e.nombre"></option></template>
                    </select>
                </div>
            </template>

            <div class="cfdi-estado" :class="e.faltantes.length ? 'pend' : 'ok'">
                <i class="fas" :class="e.faltantes.length ? 'fa-exclamation-triangle' : 'fa-check-circle'" style="font-size:18px;margin-top:1px;"></i>
                <div>
                    <strong x-text="e.faltantes.length ? 'Falta configurar para poder timbrar' : 'Listo para timbrar'"></strong>
                    <template x-if="e.faltantes.length"><ul><template x-for="f in e.faltantes"><li x-text="f"></li></template></ul></template>
                    <template x-if="!e.faltantes.length && e.series && e.series.length">
                        <div style="margin-top:2px;">Series que timbran con este emisor: <span x-text="e.series.join(', ')"></span></div>
                    </template>
                </div>
            </div>

            {{-- 1. Datos fiscales --}}
            <div class="cfdi-bloque">
                <h4>1. Datos fiscales del emisor</h4>
                <div class="sub">Tal como aparecen en la Constancia de Situación Fiscal. La razón social va sin el régimen de capital (sin "SA DE CV").</div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Razón social *</label>
                        <input type="text" class="form-control" x-model="f.razon_social" maxlength="150" style="text-transform:uppercase">
                    </div>
                    <div class="form-group">
                        <label>RFC *</label>
                        <input type="text" class="form-control" x-model="f.rfc" maxlength="13" style="text-transform:uppercase">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Régimen fiscal *</label>
                        <select class="form-control" x-model="f.regimen">
                            <option value="">Selecciona…</option>
                            <template x-for="r in regimenes" :key="r.clave"><option :value="r.clave" x-text="r.clave + ' — ' + r.descripcion" :selected="r.clave === f.regimen"></option></template>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Código postal del domicilio fiscal *</label>
                        <input type="text" class="form-control" x-model="f.codigo_postal" maxlength="5" inputmode="numeric">
                        <div class="help-text">Se usa como lugar de expedición cuando la sucursal no tiene código postal.</div>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Registro patronal (IMSS)</label>
                        <input type="text" class="form-control" x-model="f.registro_patronal" maxlength="20" style="text-transform:uppercase">
                        <div class="help-text">Obligatorio para timbrar recibos de nómina de trabajadores con seguridad social.</div>
                    </div>
                    <div class="form-group">
                        <label>Clase de riesgo de trabajo</label>
                        <select class="form-control" x-model="f.riesgo_puesto">
                            <option value="">Selecciona…</option>
                            <option value="1">Clase I</option><option value="2">Clase II</option><option value="3">Clase III</option>
                            <option value="4">Clase IV</option><option value="5">Clase V</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Entidad donde se presta el servicio</label>
                        <select class="form-control" x-model="f.entidad_federativa">
                            <option value="">Selecciona…</option>
                            @foreach(\App\Services\Cfdi\Nominas::ESTADOS as $clave => $nombre)
                                <option value="{{ $clave }}">{{ $nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <template x-if="empresa && (!f.rfc || !f.razon_social)">
                    <button type="button" class="btn-config btn-config-outline btn-config-sm" @click="copiarEmpresa()"><i class="fas fa-copy"></i> Usar los datos de la empresa</button>
                </template>
            </div>

            {{-- 2. CSD --}}
            <div class="cfdi-bloque">
                <h4>2. Certificado de Sello Digital (CSD)</h4>
                <div class="sub">Se tramita en CertiSAT. Es distinto de la e.firma: el CSD trae un archivo .cer, un .key y la contraseña de la llave.</div>

                <template x-if="e.csd && !e.csd.error">
                    <div style="margin-bottom:12px;">
                        <div class="cfdi-dato"><span>No. de certificado</span><strong x-text="e.csd.no_serie"></strong></div>
                        <div class="cfdi-dato"><span>RFC</span><strong x-text="e.csd.rfc"></strong></div>
                        <div class="cfdi-dato"><span>Vigencia</span>
                            <strong><span x-text="fecha(e.csd.desde)"></span> al <span x-text="fecha(e.csd.hasta)"></span>
                                <span class="cfdi-chip" :class="e.csd.dias < 0 ? 'bad' : (e.csd.dias <= 30 ? 'warn' : 'good')"
                                      x-text="e.csd.dias < 0 ? 'vencido' : (e.csd.dias + ' días')"></span></strong></div>
                        <div class="cfdi-dato"><span>Origen</span>
                            <strong x-text="e.csd.origen === 'emisor' ? ('Subido ' + (e.csd.subido || '')) : 'Configurado en el servidor'"></strong></div>
                    </div>
                </template>
                <template x-if="e.csd && e.csd.error"><div class="cfdi-err" x-text="'Certificado actual con problema: ' + e.csd.error"></div></template>
                <template x-if="!e.csd"><div style="font-size:13px;color:#92400e;margin-bottom:12px;">Todavía no se ha subido un CSD.</div></template>

                <div class="form-row-3">
                    <div class="form-group">
                        <label>Certificado (.cer)</label>
                        <input type="file" class="form-control form-control-file" accept=".cer" x-ref="cer">
                    </div>
                    <div class="form-group">
                        <label>Llave privada (.key)</label>
                        <input type="file" class="form-control form-control-file" accept=".key" x-ref="key">
                    </div>
                    <div class="form-group">
                        <label>Contraseña de la llave</label>
                        <input type="password" class="form-control" x-model="csdPassword" autocomplete="new-password">
                    </div>
                </div>
                <div style="font-size:12px;color:#6c757d;margin-bottom:10px;">Se valida que el certificado esté vigente, que sea CSD, que la llave y la contraseña le correspondan y que el RFC coincida. La llave se guarda cifrada.</div>
                <button type="button" class="btn-config btn-config-primary btn-config-sm" @click="subirCsd()" :disabled="ocupado">
                    <i class="fas fa-upload"></i> <span x-text="e.csd ? 'Reemplazar CSD' : 'Validar y subir CSD'"></span>
                </button>
                <div class="cfdi-err" x-show="errorCsd" x-text="errorCsd"></div>
            </div>

            {{-- 3. PAC --}}
            <div class="cfdi-bloque">
                <h4>3. Proveedor de timbrado (PAC): SW Sapien</h4>
                <div class="sub">Usuario y contraseña de la cuenta de timbrado contratada con SW Sapien.
                    <template x-if="e.pac.origen === 'servidor' && !f.pac_usuario"><span class="cfdi-chip warn">Hoy se usan las credenciales del servidor</span></template>
                </div>
                <div class="form-group cfdi-amb">
                    <label><input type="radio" value="pruebas" x-model="f.pac_ambiente"> Pruebas (sandbox, sin validez fiscal)</label>
                    <label><input type="radio" value="produccion" x-model="f.pac_ambiente"> Producción</label>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Usuario del PAC</label>
                        <input type="text" class="form-control" x-model="f.pac_usuario" autocomplete="off">
                    </div>
                    <div class="form-group">
                        <label>Contraseña del PAC</label>
                        <input type="password" class="form-control" x-model="f.pac_password" autocomplete="new-password"
                               :placeholder="e.pac_password_guardada ? '•••••••• (guardada; escribe para cambiarla)' : ''">
                    </div>
                </div>
            </div>

            <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
                <button type="button" class="btn-config btn-config-primary" @click="guardar()" :disabled="ocupado"><i class="fas fa-save"></i> Guardar datos del emisor</button>
                <button type="button" class="btn-config btn-config-outline" @click="probar()" :disabled="ocupado || !e.id"><i class="fas fa-plug"></i> Probar configuración</button>
                <span x-show="ocupado" style="color:#6b7280;font-size:13px;"><i class="fas fa-spinner fa-spin"></i> Procesando…</span>
            </div>
            <div class="cfdi-err" x-show="errorDatos" x-text="errorDatos"></div>

            <template x-if="pasos.length">
                <ul class="cfdi-pasos">
                    <template x-for="p in pasos">
                        <li><i class="fas" :class="p.ok ? 'fa-check-circle' : 'fa-times-circle'" :style="'color:' + (p.ok ? '#16a34a' : '#dc2626')"></i>
                            <div><strong x-text="p.paso"></strong><div style="color:#4b5563;" x-text="p.detalle"></div></div></li>
                    </template>
                </ul>
            </template>
        </div>
    </template>
</div>

<script>
function emisorCfdi() {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || document.querySelector('input[name="_token"]')?.value;
    const vacio = { id: null, faltantes: ['No hay emisor configurado'], csd: null, pac: { origen: null, ambiente: 'pruebas' }, series: [] };
    return {
        cargando: true, ocupado: false, emisores: [], emisorId: null, regimenes: [], empresa: null,
        e: vacio, f: {}, csdPassword: '', errorCsd: '', errorDatos: '', pasos: [],

        async cargar() {
            this.cargando = !this.e.id;
            const r = await this.pedir('GET', '{{ route('config.cfdi') }}' + (this.emisorId ? '?emisor=' + this.emisorId : ''));
            this.cargando = false;
            if (!r) return;
            this.emisores = r.emisores; this.regimenes = r.regimenes; this.empresa = r.empresa;
            this.aplicar(r.emisor);
        },
        aplicar(em) {
            this.e = em || vacio;
            this.emisorId = this.e.id;
            this.f = {
                id: this.e.id, razon_social: this.e.razon_social || '', rfc: this.e.rfc || '', regimen: this.e.regimen || '',
                codigo_postal: this.e.codigo_postal || '', pac_ambiente: this.e.pac_ambiente || 'pruebas',
                pac_usuario: this.e.pac_usuario || '', pac_password: '',
                registro_patronal: this.e.registro_patronal || '', riesgo_puesto: this.e.riesgo_puesto || '',
                entidad_federativa: this.e.entidad_federativa || '',
            };
        },
        copiarEmpresa() {
            if (!this.empresa) return;
            this.f.razon_social = this.f.razon_social || (this.empresa.razon_social || '').toUpperCase();
            this.f.rfc = this.f.rfc || (this.empresa.rfc || '').toUpperCase();
            this.f.codigo_postal = this.f.codigo_postal || this.empresa.codigo_postal || '';
        },
        async guardar() {
            this.errorDatos = '';
            if (this.f.pac_ambiente === 'produccion' && this.e.pac_ambiente !== 'produccion'
                && !confirm('En producción cada factura timbrada tiene validez fiscal ante el SAT y consume timbres. ¿Continuar?')) return;
            this.ocupado = true;
            const r = await this.pedir('POST', '{{ route('config.cfdi.datos') }}', this.f, m => this.errorDatos = m);
            this.ocupado = false;
            if (!r) return;
            this.aplicar(r.emisor);
            if (!this.emisores.some(x => x.id === r.emisor.id)) this.emisores.push({ id: r.emisor.id, nombre: r.emisor.razon_social, rfc: r.emisor.rfc });
            this.pasos = [];
            this.aviso(r.message);
        },
        async subirCsd() {
            this.errorCsd = '';
            if (!this.e.id) { this.errorCsd = 'Primero guarda los datos fiscales del emisor'; return; }
            const cer = this.$refs.cer.files[0], key = this.$refs.key.files[0];
            if (!cer || !key || !this.csdPassword) { this.errorCsd = 'Selecciona el .cer, el .key y escribe la contraseña'; return; }
            const fd = new FormData();
            fd.append('id', this.e.id); fd.append('cer', cer); fd.append('key', key); fd.append('password', this.csdPassword);
            this.ocupado = true;
            const r = await this.pedir('POST', '{{ route('config.cfdi.csd') }}', fd, m => this.errorCsd = m);
            this.ocupado = false;
            if (!r) return;
            this.csdPassword = ''; this.$refs.cer.value = ''; this.$refs.key.value = '';
            this.aplicar(r.emisor);
            this.pasos = [];
            this.aviso(r.message);
        },
        async probar() {
            this.ocupado = true; this.pasos = [];
            const r = await this.pedir('POST', '{{ route('config.cfdi.probar') }}', { id: this.e.id }, m => this.errorDatos = m);
            this.ocupado = false;
            if (r) this.pasos = r.pasos;
        },
        async pedir(metodo, url, cuerpo, alError) {
            const opts = { method: metodo, headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf } };
            if (cuerpo instanceof FormData) opts.body = cuerpo;
            else if (cuerpo) { opts.body = JSON.stringify(cuerpo); opts.headers['Content-Type'] = 'application/json'; }
            try {
                const res = await fetch(url, opts);
                const d = await res.json().catch(() => ({}));
                if (!res.ok || d.success === false) {
                    const m = d.errors ? Object.values(d.errors).flat().join(' ') : (d.message || ('Error ' + res.status));
                    alError ? alError(m) : alert(m);
                    return null;
                }
                return d;
            } catch (err) {
                (alError || alert)('No se pudo conectar: ' + err.message);
                return null;
            }
        },
        aviso(m) {
            if (window.Swal) Swal.fire({ icon: 'success', title: m, timer: 2500, showConfirmButton: false });
        },
        fecha(s) { if (!s) return ''; const [a, m, d] = s.split('-'); return `${d}/${m}/${a}`; },
    };
}
</script>
