import { Head } from '@inertiajs/react';
import { RotateCcw } from 'lucide-react';
import { useEffect, useState } from 'react';
import { PageHeader } from '@/components/horalo/page-header';
import { PageTransition } from '@/components/horalo/page-transition';
import {
    BACKGROUNDS,
    backgroundHex,
    useHoraloAppearance,
} from '@/lib/horalo-appearance';
import type {
    CardStyle,
    Density,
    HeadingFont,
    MotionLevel,
    TextSize,
} from '@/lib/horalo-appearance';

const TEXT_SIZES: TextSize[] = ['S', 'M', 'L', 'XL'];
const FONTS: HeadingFont[] = ['Urbanist', 'Oswald'];
const STYLES: CardStyle[] = ['Solid', 'Glass'];
const DENSITIES: Density[] = ['Comfortable', 'Compact'];
const MOTIONS: MotionLevel[] = ['Full', 'Calm'];

function Seg<T extends string>({
    options,
    value,
    onChange,
    ariaLabel,
}: {
    options: T[];
    value: T;
    onChange: (value: T) => void;
    ariaLabel: string;
}) {
    return (
        <div className="h-seg" role="group" aria-label={ariaLabel}>
            {options.map((option) => (
                <button
                    key={option}
                    type="button"
                    aria-pressed={value === option}
                    onClick={() => onChange(option)}
                >
                    {option}
                </button>
            ))}
        </div>
    );
}

function Preview() {
    return (
        <aside className="h-preview" aria-label="Live appearance preview">
            <div className="h-preview__bar">
                <span className="h-preview__dot" />
                <span className="h-preview__dot" />
                <span className="h-preview__dot" />
                <span className="h-mono ml-auto text-[9px] text-[var(--h-muted)]">
                    preview
                </span>
            </div>
            <div className="h-preview__body">
                <div className="h-preview__side">
                    <div className="h-preview__line is-active" />
                    <div className="h-preview__line" />
                    <div className="h-preview__line" />
                    <div className="h-preview__line" style={{ width: '70%' }} />
                    <div className="h-preview__line" />
                    <div className="h-preview__line" style={{ width: '55%' }} />
                    <div className="mt-3 flex items-center gap-1.5">
                        <span
                            className="h-av h-av--sm h-av--peach"
                            style={{ width: 18, height: 18, fontSize: 7 }}
                        >
                            TV
                        </span>
                    </div>
                </div>
                <div className="h-preview__main">
                    <div>
                        <div className="h-preview__heading">
                            Good afternoon, Tomás
                        </div>
                        <div
                            className="h-muted"
                            style={{ fontSize: 10, marginTop: 1 }}
                        >
                            18 people tracking right now
                        </div>
                    </div>

                    <div className="grid grid-cols-2 gap-2">
                        <div className="h-preview__card">
                            <div
                                className="h-stat__label"
                                style={{ fontSize: 9 }}
                            >
                                Productivity
                            </div>
                            <div
                                className="h-preview__heading"
                                style={{ fontSize: 22 }}
                            >
                                92.4%
                            </div>
                            <div className="h-bar__track" style={{ height: 5 }}>
                                <div
                                    className="h-bar__fill"
                                    style={{ transform: 'scaleX(0.92)' }}
                                />
                            </div>
                        </div>
                        <div className="h-preview__card">
                            <div
                                className="h-stat__label"
                                style={{ fontSize: 9 }}
                            >
                                Tracked
                            </div>
                            <div
                                className="h-preview__heading"
                                style={{ fontSize: 22 }}
                            >
                                312h
                            </div>
                            <div className="flex gap-1">
                                {[0.9, 0.6, 1, 0.75, 0.5, 0.85].map(
                                    (height, index) => (
                                        <span
                                            key={index}
                                            style={{
                                                width: 8,
                                                height: 18 * height,
                                                alignSelf: 'flex-end',
                                                borderRadius: 2,
                                                background:
                                                    'var(--h-accent-2-line)',
                                            }}
                                        />
                                    ),
                                )}
                            </div>
                        </div>
                    </div>

                    <div className="h-preview__card">
                        <div
                            className="h-bar"
                            style={{ gridTemplateColumns: '1fr 1.4fr auto' }}
                        >
                            <span
                                className="h-bar__label"
                                style={{ fontSize: 9 }}
                            >
                                Design
                            </span>
                            <div className="h-bar__track" style={{ height: 5 }}>
                                <div
                                    className="h-bar__fill"
                                    style={{ transform: 'scaleX(0.88)' }}
                                />
                            </div>
                            <span
                                className="h-bar__value"
                                style={{ fontSize: 9 }}
                            >
                                88%
                            </span>
                        </div>
                        <div
                            className="h-bar mt-1.5"
                            style={{ gridTemplateColumns: '1fr 1.4fr auto' }}
                        >
                            <span
                                className="h-bar__label"
                                style={{ fontSize: 9 }}
                            >
                                Engineering
                            </span>
                            <div className="h-bar__track" style={{ height: 5 }}>
                                <div
                                    className="h-bar__fill"
                                    style={{ transform: 'scaleX(0.72)' }}
                                />
                            </div>
                            <span
                                className="h-bar__value"
                                style={{ fontSize: 9 }}
                            >
                                72%
                            </span>
                        </div>
                    </div>

                    <div className="flex gap-2">
                        <span className="h-btn h-btn--primary h-btn--sm">
                            Log time
                        </span>
                        <span className="h-btn h-btn--sm">Request leave</span>
                    </div>
                </div>
            </div>
        </aside>
    );
}

export default function Appearance() {
    const { settings, updateAppearance, resetAppearance } =
        useHoraloAppearance();
    const [hex, setHex] = useState(backgroundHex(String(settings.background)));
    const presetActive = BACKGROUNDS.some(
        (item) => item.key === settings.background,
    );

    useEffect(() => {
        setHex(backgroundHex(String(settings.background)));
    }, [settings.background]);

    return (
        <>
            <Head title="Appearance settings" />

            <PageTransition>
                <PageHeader
                    title="Appearance"
                    subtitle="Tune the workspace look. Every change applies instantly and is saved on this device."
                    actions={
                        <button
                            type="button"
                            className="h-btn"
                            onClick={() => {
                                resetAppearance();
                                setHex('#0a0a0a');
                            }}
                        >
                            <RotateCcw /> Reset
                        </button>
                    }
                />

                <div className="h-grid h-split">
                    <div>
                        <section className="h-settings-section">
                            <h2>Background</h2>
                            <p>
                                Pick a tint for the canvas or enter your own
                                hex.
                            </p>

                            <div className="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-3">
                                {BACKGROUNDS.map((background) => (
                                    <button
                                        key={background.key}
                                        type="button"
                                        className={`h-swatch${
                                            settings.background ===
                                            background.key
                                                ? ' is-active'
                                                : ''
                                        }`}
                                        onClick={() =>
                                            updateAppearance({
                                                background: background.key,
                                            })
                                        }
                                        aria-pressed={
                                            settings.background ===
                                            background.key
                                        }
                                    >
                                        <span
                                            className="h-swatch__dot"
                                            style={{
                                                background: background.color,
                                            }}
                                        />
                                        {background.label}
                                    </button>
                                ))}
                            </div>

                            <div className="h-settings-row">
                                <div className="h-settings-row__label">
                                    <b>Custom color</b>
                                    <small>Any 6-digit hex value.</small>
                                </div>
                                <div className="flex items-center gap-2">
                                    <input
                                        type="color"
                                        aria-label="Pick a custom background color"
                                        value={hex}
                                        onChange={(event) => {
                                            setHex(event.target.value);
                                            updateAppearance({
                                                background: event.target.value,
                                            });
                                        }}
                                        style={{
                                            width: 38,
                                            height: 32,
                                            border: '1px solid var(--h-line)',
                                            borderRadius: 8,
                                            background: 'transparent',
                                        }}
                                    />
                                    <input
                                        className="h-input"
                                        style={{ width: 110 }}
                                        value={hex}
                                        onChange={(event) => {
                                            const value = event.target.value;
                                            setHex(value);

                                            if (
                                                /^#[0-9a-fA-F]{6}$/.test(value)
                                            ) {
                                                updateAppearance({
                                                    background: value,
                                                });
                                            }
                                        }}
                                        aria-label="Custom background hex"
                                    />
                                </div>
                            </div>

                            {!presetActive && (
                                <p className="h-help">
                                    Using a custom background. Pick a preset to
                                    go back.
                                </p>
                            )}
                        </section>

                        <section className="h-settings-section">
                            <h2>Type</h2>
                            <p>
                                Text size and heading family for the whole app.
                            </p>

                            <div className="h-settings-row">
                                <div className="h-settings-row__label">
                                    <b>Text size</b>
                                    <small>Base UI scale.</small>
                                </div>
                                <Seg
                                    options={TEXT_SIZES}
                                    value={settings.textSize}
                                    onChange={(value) =>
                                        updateAppearance({ textSize: value })
                                    }
                                    ariaLabel="Text size"
                                />
                            </div>

                            <div className="h-settings-row">
                                <div className="h-settings-row__label">
                                    <b>Heading font</b>
                                    <small>
                                        Used for page titles and big numbers.
                                    </small>
                                </div>
                                <Seg
                                    options={FONTS}
                                    value={settings.headingFont}
                                    onChange={(value) =>
                                        updateAppearance({ headingFont: value })
                                    }
                                    ariaLabel="Heading font"
                                />
                            </div>
                        </section>

                        <section className="h-settings-section">
                            <h2>Surface</h2>
                            <p>Card material, corner radius and density.</p>

                            <div className="h-settings-row">
                                <div className="h-settings-row__label">
                                    <b>Style</b>
                                    <small>
                                        Solid is flat, Glass adds blur and
                                        translucency.
                                    </small>
                                </div>
                                <Seg
                                    options={STYLES}
                                    value={settings.style}
                                    onChange={(value) =>
                                        updateAppearance({ style: value })
                                    }
                                    ariaLabel="Card style"
                                />
                            </div>

                            <div className="h-settings-row">
                                <div className="h-settings-row__label">
                                    <b>Roundness</b>
                                    <small>
                                        {settings.roundness}px corner radius.
                                    </small>
                                </div>
                                <input
                                    type="range"
                                    className="h-slider"
                                    style={{ width: 180 }}
                                    min={4}
                                    max={26}
                                    value={settings.roundness}
                                    onChange={(event) =>
                                        updateAppearance({
                                            roundness: Number(
                                                event.target.value,
                                            ),
                                        })
                                    }
                                    aria-label="Corner roundness"
                                />
                            </div>

                            <div className="h-settings-row">
                                <div className="h-settings-row__label">
                                    <b>Density</b>
                                    <small>
                                        Comfortable or tighter table rows.
                                    </small>
                                </div>
                                <Seg
                                    options={DENSITIES}
                                    value={settings.density}
                                    onChange={(value) =>
                                        updateAppearance({ density: value })
                                    }
                                    ariaLabel="Density"
                                />
                            </div>
                        </section>

                        <section className="h-settings-section">
                            <h2>Effects</h2>
                            <p>Glow, focus ring and motion.</p>

                            <div className="h-settings-row">
                                <div className="h-settings-row__label">
                                    <b>Glow</b>
                                    <small>{settings.glow}% accent glow.</small>
                                </div>
                                <input
                                    type="range"
                                    className="h-slider"
                                    style={{ width: 180 }}
                                    min={0}
                                    max={100}
                                    value={settings.glow}
                                    onChange={(event) =>
                                        updateAppearance({
                                            glow: Number(event.target.value),
                                        })
                                    }
                                    aria-label="Glow"
                                />
                            </div>

                            <div className="h-settings-row">
                                <div className="h-settings-row__label">
                                    <b>Focus ring</b>
                                    <small>
                                        Visible on keyboard navigation.
                                    </small>
                                </div>
                                <div className="flex items-center gap-2">
                                    <input
                                        type="color"
                                        aria-label="Focus ring color"
                                        value={settings.focusRing}
                                        onChange={(event) =>
                                            updateAppearance({
                                                focusRing: event.target.value,
                                            })
                                        }
                                        style={{
                                            width: 38,
                                            height: 32,
                                            border: '1px solid var(--h-line)',
                                            borderRadius: 8,
                                            background: 'transparent',
                                        }}
                                    />
                                    <button
                                        type="button"
                                        className="h-btn h-btn--sm"
                                        onClick={() =>
                                            updateAppearance({
                                                focusRing: '#8bb6ef',
                                            })
                                        }
                                    >
                                        Default
                                    </button>
                                </div>
                            </div>

                            <div className="h-settings-row">
                                <div className="h-settings-row__label">
                                    <b>Motion</b>
                                    <small>
                                        Full animations or a calmer, reduced
                                        set.
                                    </small>
                                </div>
                                <Seg
                                    options={MOTIONS}
                                    value={settings.motion}
                                    onChange={(value) =>
                                        updateAppearance({ motion: value })
                                    }
                                    ariaLabel="Motion"
                                />
                            </div>
                        </section>

                        <p className="mt-3 text-[11px] text-[var(--h-muted)]">
                            Saved to localStorage · applied through CSS
                            variables · no page reload needed.
                        </p>
                    </div>

                    <Preview />
                </div>
            </PageTransition>
        </>
    );
}
