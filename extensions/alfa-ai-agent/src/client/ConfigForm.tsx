import { FormEvent, useEffect, useState } from 'react';
import {
    CheckCircle2,
    Eye,
    EyeOff,
    KeyRound,
    LoaderCircle,
    PlugZap,
    Save,
    TriangleAlert,
    X,
} from 'lucide-react';
import { aaApi, formatTime, type AiConfig, type ConfigResponse } from './api';

type Props = {
    serverIdentifier: string;
    config: AiConfig;
    onSaved: (config: AiConfig) => void;
    onClose?: () => void;
};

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

    useEffect(() => {
        setEndpoint(config.endpoint ?? '');
        setModel(config.model ?? '');
        setCustomInstruction(config.custom_instruction ?? '');
        setEnabled(config.enabled ?? true);
    }, [config.endpoint, config.model, config.custom_instruction, config.enabled]);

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
        if (saving || testing) return;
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
        if (saving || testing) return;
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
                            Model <small>nama model di endpoint</small>
                        </span>
                        <input
                            type="text"
                            value={model}
                            onChange={(event) => setModel(event.target.value)}
                            placeholder="gpt-4o-mini"
                            spellCheck={false}
                            autoComplete="off"
                        />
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
                    <button type="submit" className="aa-btn is-primary" disabled={saving || testing}>
                        {saving ? <LoaderCircle size={15} className="aa-spin" aria-hidden /> : <Save size={15} aria-hidden />}
                        {saving ? 'Menyimpan...' : 'Simpan'}
                    </button>
                    <button
                        type="button"
                        className="aa-btn"
                        onClick={handleTest}
                        disabled={saving || testing}
                    >
                        {testing ? (
                            <LoaderCircle size={15} className="aa-spin" aria-hidden />
                        ) : (
                            <PlugZap size={15} aria-hidden />
                        )}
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
                    {config.settings.request_timeout} detik.
                </p>
            </form>
        </section>
    );
}
