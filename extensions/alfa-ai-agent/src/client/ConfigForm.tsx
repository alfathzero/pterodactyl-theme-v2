import { FormEvent, useEffect, useState } from 'react';
import {
    Activity,
    CheckCircle2,
    Download,
    Eye,
    EyeOff,
    KeyRound,
    LoaderCircle,
    PlugZap,
    PowerOff,
    Save,
    Trash2,
    TriangleAlert,
    X,
} from 'lucide-react';
import {
    aaApi,
    formatTime,
    type AiConfig,
    type AiModel,
    type ConfigResponse,
    type ImportModelsResponse,
    type ModelsActionResponse,
    type ModelsResponse,
    type TestModelsResponse,
} from './api';

type Props = {
    serverIdentifier: string;
    config: AiConfig;
    onSaved: (config: AiConfig) => void;
    onClose?: () => void;
};

function modelStatusLabel(status: string): string {
    if (status === 'alive') return 'hidup';
    if (status === 'dead') return 'mati';
    return 'belum dites';
}

export default function ConfigForm({ serverIdentifier, config, onSaved, onClose }: Props) {
    const [endpoint, setEndpoint] = useState(config.endpoint ?? '');
    const [apiKey, setApiKey] = useState('');
    const [model, setModel] = useState(config.model ?? '');
    const [customInstruction, setCustomInstruction] = useState(config.custom_instruction ?? '');
    const [enabled, setEnabled] = useState(config.enabled ?? true);
    const [clearApiKey, setClearApiKey] = useState(false);
    const [showKey, setShowKey] = useState(false);
    const [saving, setSaving] = useState(false);
    const [testing, setTesting] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [success, setSuccess] = useState<string | null>(null);
    const [models, setModels] = useState<AiModel[]>([]);
    const [modelsLoading, setModelsLoading] = useState(true);
    const [modelBusy, setModelBusy] = useState<string | null>(null);

    const busy = saving || testing || modelBusy !== null;

    useEffect(() => {
        setEndpoint(config.endpoint ?? '');
        setModel(config.model ?? '');
        setCustomInstruction(config.custom_instruction ?? '');
        setEnabled(config.enabled ?? true);
    }, [config.endpoint, config.model, config.custom_instruction, config.enabled]);

    useEffect(() => {
        let cancelled = false;
        setModelsLoading(true);
        aaApi<ModelsResponse>(serverIdentifier, '/config/models')
            .then((response) => {
                if (!cancelled) setModels(response.models);
            })
            .catch(() => {
                // Abaikan: daftar model bisa diambil ulang lewat tombol Import.
            })
            .finally(() => {
                if (!cancelled) setModelsLoading(false);
            });
        return () => {
            cancelled = true;
        };
    }, [serverIdentifier]);

    const validate = (): string | null => {
        if (!endpoint.trim()) return 'Endpoint wajib diisi.';
        if (!/^https?:\/\//i.test(endpoint.trim())) return 'Endpoint harus diawali http:// atau https://.';
        if (!clearApiKey && apiKey.trim() === '' && !config.has_api_key) {
            return 'API key wajib diisi.';
        }
        return null;
    };

    const save = async (): Promise<AiConfig | null> => {
        const invalid = validate();
        if (invalid) {
            setError(invalid);
            return null;
        }

        const response = await aaApi<ConfigResponse>(serverIdentifier, '/config', {
            method: 'PUT',
            body: JSON.stringify({
                endpoint: endpoint.trim(),
                api_key: apiKey.trim() === '' ? null : apiKey.trim(),
                model: model.trim() === '' ? null : model.trim(),
                custom_instruction: customInstruction.trim() === '' ? null : customInstruction.trim(),
                enabled,
                clear_api_key: clearApiKey,
            }),
        });

        setApiKey('');
        setClearApiKey(false);
        onSaved(response.config);
        return response.config;
    };

    const handleSave = async (event: FormEvent) => {
        event.preventDefault();
        if (busy) return;
        setError(null);
        setSuccess(null);
        setSaving(true);
        try {
            await save();
            setSuccess('Konfigurasi AI Agent disimpan.');
        } catch (err) {
            setError((err as Error).message);
        } finally {
            setSaving(false);
        }
    };

    const handleTest = async () => {
        if (busy) return;
        setError(null);
        setSuccess(null);
        setTesting(true);
        try {
            await save();
            const response = await aaApi<{
                message: string;
                reply?: string;
                config: AiConfig;
            }>(serverIdentifier, '/config/test', { method: 'POST', body: JSON.stringify({}) });
            onSaved(response.config);
            setSuccess(
                response.reply
                    ? `${response.message} Jawaban: ${response.reply}`
                    : response.message
            );
        } catch (err) {
            setError((err as Error).message);
        } finally {
            setTesting(false);
        }
    };

    const importModels = async (freeOnly: boolean) => {
        if (busy) return;
        setError(null);
        setSuccess(null);

        if (!endpoint.trim()) {
            setError('Endpoint wajib diisi sebelum import model.');
            return;
        }
        if (apiKey.trim() === '' && (clearApiKey || !config.has_api_key)) {
            setError('API key wajib diisi sebelum import model.');
            return;
        }

        setModelBusy(freeOnly ? 'free' : 'import');
        try {
            const response = await aaApi<ImportModelsResponse>(serverIdentifier, '/config/models/import', {
                method: 'POST',
                body: JSON.stringify({
                    endpoint: endpoint.trim(),
                    api_key: apiKey.trim() === '' ? null : apiKey.trim(),
                    free_only: freeOnly,
                }),
            });
            setModels(response.models);
            setSuccess(response.message);
            if (model.trim() === '') {
                const first = response.models.find((item) => item.enabled);
                if (first) setModel(first.model_id);
            }
        } catch (err) {
            setError((err as Error).message);
        } finally {
            setModelBusy(null);
        }
    };

    const testModels = async () => {
        if (busy) return;
        setError(null);
        setSuccess(null);
        if (models.length === 0) {
            setError('Import model dulu sebelum tes.');
            return;
        }
        setModelBusy('test');
        try {
            const response = await aaApi<TestModelsResponse>(serverIdentifier, '/config/models/test', {
                method: 'POST',
                body: JSON.stringify({}),
            });
            setModels(response.models);
            setSuccess(response.message);
        } catch (err) {
            setError((err as Error).message);
        } finally {
            setModelBusy(null);
        }
    };

    const disableDeadModels = async () => {
        if (busy) return;
        setError(null);
        setSuccess(null);
        if (models.length === 0) {
            setError('Belum ada model tersimpan.');
            return;
        }
        setModelBusy('disable-dead');
        try {
            const response = await aaApi<ModelsActionResponse>(
                serverIdentifier,
                '/config/models/disable-dead',
                { method: 'POST', body: JSON.stringify({}) }
            );
            setModels(response.models);
            setSuccess(response.message);
        } catch (err) {
            setError((err as Error).message);
        } finally {
            setModelBusy(null);
        }
    };

    const removeAllModels = async () => {
        if (busy) return;
        if (!window.confirm('Hapus semua model yang diimport?')) return;
        setError(null);
        setSuccess(null);
        setModelBusy('remove');
        try {
            const response = await aaApi<ModelsActionResponse>(serverIdentifier, '/config/models', {
                method: 'DELETE',
            });
            setModels(response.models);
            setSuccess(response.message);
        } catch (err) {
            setError((err as Error).message);
        } finally {
            setModelBusy(null);
        }
    };

    const toggleModel = async (item: AiModel) => {
        if (busy) return;
        setError(null);
        setModelBusy(`toggle-${item.id}`);
        try {
            const response = await aaApi<ModelsActionResponse>(
                serverIdentifier,
                `/config/models/${item.id}`,
                {
                    method: 'PATCH',
                    body: JSON.stringify({ enabled: !item.enabled }),
                }
            );
            setModels(response.models);
        } catch (err) {
            setError((err as Error).message);
        } finally {
            setModelBusy(null);
        }
    };

    const loadingIcon = <LoaderCircle size={15} className="aa-spin" aria-hidden />;

    return (
        <section className="aa-card aa-config" aria-label="Konfigurasi AI Agent">
            <div className="aa-card-head">
                <div className="aa-card-title">
                    <KeyRound size={17} aria-hidden />
                    <h2>Konfigurasi AI Agent</h2>
                </div>
                {onClose ? (
                    <button type="button" className="aa-icon-btn" onClick={onClose} aria-label="Tutup pengaturan">
                        <X size={16} aria-hidden />
                    </button>
                ) : null}
            </div>

            {!config.configured ? (
                <p className="aa-hint">
                    Atur endpoint, API key, dan model dulu. Pengaturan ini hanya untuk server ini dan tidak
                    dibagikan ke user atau server lain.
                </p>
            ) : null}

            <form className="aa-form" onSubmit={handleSave}>
                <label className="aa-field">
                    <span>
                        Endpoint <small>URL OpenAI-compatible (mis. https://api.openai.com/v1)</small>
                    </span>
                    <input
                        type="url"
                        value={endpoint}
                        onChange={(event) => setEndpoint(event.target.value)}
                        placeholder="https://api.openai.com/v1"
                        spellCheck={false}
                        autoComplete="off"
                        required
                    />
                </label>

                <label className="aa-field">
                    <span>
                        API Key{' '}
                        <small>
                            {config.has_api_key
                                ? 'sudah tersimpan · kosongkan jika tidak diubah'
                                : 'belum ada API key tersimpan'}
                        </small>
                    </span>
                    <div className="aa-key-row">
                        <input
                            type={showKey ? 'text' : 'password'}
                            value={apiKey}
                            onChange={(event) => setApiKey(event.target.value)}
                            placeholder={config.has_api_key ? '•••••••••••• (tersimpan)' : 'sk-...'}
                            autoComplete="new-password"
                            spellCheck={false}
                            disabled={clearApiKey}
                        />
                        <button
                            type="button"
                            className="aa-icon-btn"
                            onClick={() => setShowKey((value) => !value)}
                            aria-label={showKey ? 'Sembunyikan API key' : 'Tampilkan API key'}
                            aria-pressed={showKey}
                        >
                            {showKey ? <EyeOff size={16} aria-hidden /> : <Eye size={16} aria-hidden />}
                        </button>
                    </div>
                </label>

                {config.has_api_key ? (
                    <label className="aa-check">
                        <input
                            type="checkbox"
                            checked={clearApiKey}
                            onChange={(event) => setClearApiKey(event.target.checked)}
                        />
                        <span>Hapus API key tersimpan (isi API key baru kalau perlu)</span>
                    </label>
                ) : null}

                <div className="aa-grid-2">
                    <label className="aa-field">
                        <span>
                            Model <small>nama model di endpoint · bisa manual atau pilih dari daftar</small>
                        </span>
                        <input
                            type="text"
                            value={model}
                            onChange={(event) => setModel(event.target.value)}
                            placeholder="gpt-4o-mini"
                            spellCheck={false}
                            autoComplete="off"
                            list="aa-model-options"
                            maxLength={191}
                        />
                        <datalist id="aa-model-options">
                            {models
                                .filter((item) => item.enabled)
                                .map((item) => (
                                    <option key={item.id} value={item.model_id} />
                                ))}
                        </datalist>
                    </label>

                    <label className="aa-field aa-field-toggle">
                        <span>Status</span>
                        <button
                            type="button"
                            className={`aa-switch ${enabled ? 'is-on' : ''}`}
                            onClick={() => setEnabled((value) => !value)}
                            role="switch"
                            aria-checked={enabled}
                        >
                            <span className="aa-switch-dot" />
                            <span>{enabled ? 'Aktif' : 'Nonaktif'}</span>
                        </button>
                    </label>
                </div>

                <div className="aa-model-tools">
                    <div className="aa-model-actions">
                        <button
                            type="button"
                            className="aa-btn"
                            onClick={() => void importModels(false)}
                            disabled={busy}
                        >
                            {modelBusy === 'import' ? loadingIcon : <Download size={15} aria-hidden />}
                            <span>{modelBusy === 'import' ? 'Scan...' : 'Import dari /models'}</span>
                        </button>
                        <button
                            type="button"
                            className="aa-btn"
                            onClick={() => void importModels(true)}
                            disabled={busy}
                        >
                            {modelBusy === 'free' ? loadingIcon : <Download size={15} aria-hidden />}
                            <span>{modelBusy === 'free' ? 'Scan...' : 'Import free only'}</span>
                        </button>
                        <button
                            type="button"
                            className="aa-btn"
                            onClick={() => void testModels()}
                            disabled={busy || models.length === 0}
                        >
                            {modelBusy === 'test' ? loadingIcon : <Activity size={15} aria-hidden />}
                            <span>{modelBusy === 'test' ? 'Menguji...' : 'Test all models'}</span>
                        </button>
                        <button
                            type="button"
                            className="aa-btn"
                            onClick={() => void disableDeadModels()}
                            disabled={busy || models.length === 0}
                        >
                            {modelBusy === 'disable-dead' ? loadingIcon : <PowerOff size={15} aria-hidden />}
                            <span>Disable dead models</span>
                        </button>
                        <button
                            type="button"
                            className="aa-btn is-danger"
                            onClick={() => void removeAllModels()}
                            disabled={busy || models.length === 0}
                        >
                            {modelBusy === 'remove' ? loadingIcon : <Trash2 size={15} aria-hidden />}
                            <span>Remove all models</span>
                        </button>
                    </div>

                    {modelsLoading ? (
                        <p className="aa-hint aa-hint-tight">Memuat daftar model...</p>
                    ) : models.length === 0 ? (
                        <p className="aa-hint aa-hint-tight">
                            Belum ada daftar model. Klik "Import dari /models" untuk scan model pakai endpoint +
                            API key di atas.
                        </p>
                    ) : (
                        <div className="aa-model-list" aria-label="Daftar model">
                            <div className="aa-model-list-head">
                                <span>{models.length} model tersimpan</span>
                                <small>
                                    {models.filter((item) => item.enabled).length} aktif · klik model untuk dipakai
                                </small>
                            </div>
                            {models.map((item) => (
                                <div
                                    key={item.id}
                                    className={`aa-model-item ${
                                        model === item.model_id ? 'is-selected' : ''
                                    } ${!item.enabled ? 'is-disabled' : ''}`}
                                >
                                    <button
                                        type="button"
                                        className="aa-model-pick"
                                        onClick={() => {
                                            if (item.enabled) setModel(item.model_id);
                                        }}
                                        disabled={!item.enabled}
                                        title={item.model_id}
                                    >
                                        <span className="aa-model-id">{item.model_id}</span>
                                        {item.is_free ? <span className="aa-badge is-free">free</span> : null}
                                        <span className={`aa-badge is-${item.status}`}>
                                            {modelStatusLabel(item.status)}
                                        </span>
                                    </button>
                                    <button
                                        type="button"
                                        className={`aa-model-toggle ${item.enabled ? 'is-on' : ''}`}
                                        role="switch"
                                        aria-checked={item.enabled}
                                        onClick={() => void toggleModel(item)}
                                        disabled={busy}
                                    >
                                        {item.enabled ? 'Aktif' : 'Nonaktif'}
                                    </button>
                                </div>
                            ))}
                        </div>
                    )}
                </div>

                <label className="aa-field">
                    <span>
                        Custom Instruction <small>opsional · instruksi tambahan untuk agent</small>
                    </span>
                    <textarea
                        rows={3}
                        value={customInstruction}
                        onChange={(event) => setCustomInstruction(event.target.value)}
                        placeholder="Contoh: Gunakan bahasa Indonesia, utamakan file di folder src, jangan ubah config world."
                    />
                </label>

                {error ? (
                    <div className="aa-banner is-danger" role="alert">
                        <TriangleAlert size={15} aria-hidden />
                        <span>{error}</span>
                    </div>
                ) : null}

                {success ? (
                    <div className="aa-banner is-success" role="status">
                        <CheckCircle2 size={15} aria-hidden />
                        <span>{success}</span>
                    </div>
                ) : null}

                <div className="aa-config-actions">
                    <button type="submit" className="aa-btn is-primary" disabled={busy}>
                        {saving ? loadingIcon : <Save size={15} aria-hidden />}
                        {saving ? 'Menyimpan...' : 'Simpan'}
                    </button>
                    <button
                        type="button"
                        className="aa-btn"
                        onClick={handleTest}
                        disabled={busy}
                    >
                        {testing ? loadingIcon : <PlugZap size={15} aria-hidden />}
                        {testing ? 'Menguji...' : 'Tes Koneksi'}
                    </button>
                    {config.last_tested_at ? (
                        <span
                            className={`aa-test-status ${
                                config.last_test_status === 'ok' ? 'is-ok' : 'is-fail'
                            }`}
                        >
                            Tes terakhir: {config.last_test_status === 'ok' ? 'berhasil' : 'gagal'} ·{' '}
                            {formatTime(config.last_tested_at)}
                        </span>
                    ) : null}
                </div>

                <p className="aa-hint aa-hint-tight">
                    Batas global: {config.settings.max_steps} langkah/pesan · file maks{' '}
                    {Math.round(config.settings.max_file_bytes / 1024)} KB · timeout{' '}
                    {config.settings.request_timeout} detik · model maks{' '}
                    {config.settings.max_models} · tes maks {config.settings.max_test_models} model.
                </p>
            </form>
        </section>
    );
}
