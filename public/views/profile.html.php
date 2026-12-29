<?php

declare(strict_types=1);
?>
        <!-- Pasek powrotu -->
        <div class="flex-between flex-wrap gap-sm mb-lg">
            <a href="/" class="btn-secondary btn-sm">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Wróć do pulpitu operacyjnego
            </a>
            <div class="flex-row flex-wrap gap-sm">
                <button type="button" class="btn-secondary btn-sm" onclick="window.print()">
                    <i class="fa-solid fa-id-badge" aria-hidden="true"></i> Drukuj legitymację serwisanta
                </button>
                <a href="/login" class="btn-primary btn-sm">
                    <i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i> Wyloguj
                </a>
            </div>
        </div>

        <!-- Układ profilu serwisanta -->
        <div class="detail-layout">
            
            <!-- Lewa kolumna: Dane pracownika, uprawnienia państwowe, zmiana hasła -->
            <div class="detail-main">
                
                <?php
                $employeeId = $user?->employeeCode ?? 'TECH-000';
                $name = $user?->fullName() ?? 'Serwisant';
                $roleTitle = ($user?->isAdmin() ?? false) ? 'Menedżer Serwisu (ADMIN)' : 'Technik Serwisu (TECHNICIAN)';
                $email = $user?->email ?? '—';
                $phone = $user?->phone ?? '—';
                $baseLocation = $user?->baseLocation ?? '—';
                $hireDate = $user !== null ? (substr($user->createdAt, 0, 10) ?: '—') : '—';
                $completedTicketsCount = $user?->completedTicketsCount ?? 0;
                $openTicketsCount = $user?->openTicketsCount ?? 0;
                $isTechnician = $user?->isTechnician() ?? false;
                $errors = $errors ?? [];
                $oldBaseLatitude = $oldBaseLatitude ?? '';
                $oldBaseLongitude = $oldBaseLongitude ?? '';
                $baseSaved = $baseSaved ?? false;
                $formatCoordinate = static fn (?float $value): string => $value === null
                    ? ''
                    : rtrim(rtrim(number_format($value, 6, '.', ''), '0'), '.');
                $baseLatitudeInput = $oldBaseLatitude !== ''
                    ? $oldBaseLatitude
                    : $formatCoordinate($user?->baseLatitude);
                $baseLongitudeInput = $oldBaseLongitude !== ''
                    ? $oldBaseLongitude
                    : $formatCoordinate($user?->baseLongitude);
                ?>
                <!-- Karta tożsamości -->
                <article class="card-block">
                    <div class="flex-between flex-wrap gap-sm mb-md">
                        <div class="flex-row">
                            <div class="avatar-circle avatar-circle--lg">
                                <i class="fa-solid fa-user-gear"></i>
                            </div>
                            <div>
                                <span class="task-id">Legitymacja Serwisowa #<?= htmlspecialchars($employeeId) ?></span>
                                <h1 class="text-xl font-extrabold"><?= htmlspecialchars($name) ?></h1>
                                <p class="text-xs text-muted font-semibold"><?= htmlspecialchars($roleTitle) ?></p>
                            </div>
                        </div>
                        <div>
                            <span class="badge-blue font-bold"><i class="fa-solid fa-circle-check"></i> AKTYWNY</span>
                        </div>
                    </div>

                    <div class="meta-grid">
                        <div class="meta-item">
                            <div class="meta-label">Adres e-mail</div>
                            <div class="meta-value font-mono"><?= htmlspecialchars($email) ?></div>
                        </div>
                        <div class="meta-item">
                            <div class="meta-label">Telefon alarmowy</div>
                            <div class="meta-value font-bold text-blue"><?= htmlspecialchars($phone) ?></div>
                        </div>
                        <div class="meta-item">
                            <div class="meta-label">Baza macierzysta</div>
                            <div class="meta-value"><?= htmlspecialchars($baseLocation) ?></div>
                        </div>
                        <div class="meta-item">
                            <div class="meta-label">Konto w bazie od</div>
                            <div class="meta-value"><?= htmlspecialchars($hireDate) ?></div>
                        </div>
                    </div>
                </article>

                <?php if ($isTechnician): ?>
                <!-- Współrzędne bazy technika -->
                <section class="card-block">
                    <h2><i class="fa-solid fa-location-dot" aria-hidden="true"></i> Współrzędne bazy technika</h2>
                    <?php if ($baseSaved): ?>
                        <p class="text-green" role="status">
                            Zapisano współrzędne bazy. Pinezka na mapie została przeniesiona do nowej lokalizacji.
                        </p>
                    <?php endif; ?>
                    <?php if (!empty($errors['form'])): ?>
                        <p class="text-red" role="alert"><?= htmlspecialchars((string) $errors['form']) ?></p>
                    <?php endif; ?>
                    <p class="text-xs text-muted mb-md">
                        Podaj współrzędne geograficzne bazy macierzystej. Po zapisie Twoja pinezka na mapie operacyjnej
                        zostanie przeniesiona na te współrzędne.
                    </p>
                    <form action="/profile/base-coordinates" method="POST">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <div class="form-group">
                            <label for="base_latitude">Szerokość geograficzna (lat):</label>
                            <input
                                type="text"
                                id="base_latitude"
                                name="base_latitude"
                                class="form-input"
                                inputmode="decimal"
                                placeholder="np. 52.4064"
                                value="<?= htmlspecialchars($baseLatitudeInput, ENT_QUOTES, 'UTF-8') ?>"
                                required
                            >
                            <?php if (!empty($errors['latitude'])): ?>
                                <p class="text-red" role="alert"><?= htmlspecialchars((string) $errors['latitude']) ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="form-group">
                            <label for="base_longitude">Długość geograficzna (lng):</label>
                            <input
                                type="text"
                                id="base_longitude"
                                name="base_longitude"
                                class="form-input"
                                inputmode="decimal"
                                placeholder="np. 16.9252"
                                value="<?= htmlspecialchars($baseLongitudeInput, ENT_QUOTES, 'UTF-8') ?>"
                                required
                            >
                            <?php if (!empty($errors['longitude'])): ?>
                                <p class="text-red" role="alert"><?= htmlspecialchars((string) $errors['longitude']) ?></p>
                            <?php endif; ?>
                        </div>
                        <p class="text-muted text-xs mb-md">
                            Zakres: szerokość od -90 do 90, długość od -180 do 180. Część dziesiętną oddziel kropką lub przecinkiem.
                        </p>
                        <button type="submit" class="btn-primary">
                            <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Zapisz współrzędne bazy
                        </button>
                    </form>
                </section>
                <?php endif; ?>

                <!-- Certyfikaty państwowe i uprawnienia techniczne -->
                <section class="card-block">
                    <h2><i class="fa-solid fa-certificate" aria-hidden="true"></i> Certyfikaty i Uprawnienia Państwowe</h2>
                    <p class="text-xs text-muted mb-md">
                        Weryfikacja kwalifikacji wymaganych przez Urząd Dozoru Technicznego (UDT) oraz Stowarzyszenie Elektryków Polskich (SEP).
                    </p>

                    <div class="meta-grid">
                        <div class="meta-item">
                            <div class="flex-between">
                                <span class="font-bold text-sm">Świadectwo Kwalifikacyjne SEP E1 + D1</span>
                                <span class="badge-green text-xs">Ważne</span>
                            </div>
                            <div class="text-xs text-muted mt-xs">Eksploatacja i Dozór instalacji do 1 kV • Nr: SEP-POZ-91823</div>
                            <div class="text-xs font-semibold mt-xs text-green"><i class="fa-solid fa-calendar-check"></i> Ważne do: 2028-06-15</div>
                        </div>

                        <div class="meta-item">
                            <div class="flex-between">
                                <span class="font-bold text-sm">Uprawnienia UDT – Konserwator UTB</span>
                                <span class="badge-green text-xs">Ważne</span>
                            </div>
                            <div class="text-xs text-muted mt-xs">Dźwigi osobowe, wciągniki, żurawie stacjonarne • Nr: UDT-W-4412</div>
                            <div class="text-xs font-semibold mt-xs text-green"><i class="fa-solid fa-calendar-check"></i> Ważne do: 2029-01-20</div>
                        </div>

                        <div class="meta-item">
                            <div class="flex-between">
                                <span class="font-bold text-sm">Prace Wysokościowe IRATA Level 1</span>
                                <span class="badge-green text-xs">Ważne</span>
                            </div>
                            <div class="text-xs text-muted mt-xs">Dostęp linowy i asekuracja na masztach wiatrowych • Nr: IR-77291</div>
                            <div class="text-xs font-semibold mt-xs text-green"><i class="fa-solid fa-calendar-check"></i> Ważne do: 2027-11-04</div>
                        </div>

                        <div class="meta-item">
                            <div class="flex-between">
                                <span class="font-bold text-sm">Diagnostyka AI Ollama &amp; Telemetria</span>
                                <span class="badge-blue text-xs">Certyfikat B2B</span>
                            </div>
                            <div class="text-xs text-muted mt-xs">Interpretacja widm wibracji FFT i modeli awaryjności • AssetFix AI</div>
                            <div class="text-xs font-semibold mt-xs text-blue"><i class="fa-solid fa-brain"></i> Bezterminowy</div>
                        </div>
                    </div>
                </section>

                <!-- TODO: Dodać bezpieczną zmianę hasła z walidacją po stronie serwera. -->

            </div>

            <!-- Prawa kolumna: Statystyki KPI technika, preferencje, sesje -->
            <aside class="detail-sidebar">
                
                <!-- Statystyki wykonawcze technika -->
                <div class="card-block mb-lg">
                    <h2><i class="fa-solid fa-chart-pie text-blue" aria-hidden="true"></i> Efektywność Serwisanta</h2>
                    
                    <div class="telemetry-box mt-md">
                        <div class="telemetry-item">
                            <span class="telemetry-label">Rozwiązane / zamknięte zlecenia</span>
                            <span class="telemetry-val text-green font-bold"><?= $completedTicketsCount ?></span>
                        </div>
                        <div class="telemetry-item">
                            <span class="telemetry-label">Otwarte / w toku zlecenia</span>
                            <span class="telemetry-val text-blue font-bold"><?= $openTicketsCount ?></span>
                        </div>
                        <div class="telemetry-item">
                            <span class="telemetry-label">Rola w systemie</span>
                            <span class="telemetry-val"><?= htmlspecialchars($user?->roleName ?? 'TECHNICIAN') ?></span>
                        </div>
                    </div>
                </div>

                <!-- Preferencje powiadomień -->
                <div class="card-block mb-lg">
                    <h2><i class="fa-solid fa-bell" aria-hidden="true"></i> Preferencje Powiadomień</h2>
                    
                    <div class="mt-md flex-col gap-md">
                        <label class="flex-row text-sm cursor-pointer">
                            <input type="checkbox" checked>
                            <span>Alerty SMS przy awariach krytycznych (2H SLA)</span>
                        </label>
                        <label class="flex-row text-sm cursor-pointer">
                            <input type="checkbox" checked>
                            <span>Poranne podsumowanie planu dnia o 06:30</span>
                        </label>
                        <label class="flex-row text-sm cursor-pointer">
                            <input type="checkbox" checked>
                            <span>Automatyczna podpowiedź AI Ollama w zgłoszeniach</span>
                        </label>
                        <label class="flex-row text-sm cursor-pointer">
                            <input type="checkbox" checked>
                            <span>Powiadomienia o zbliżających się badaniach UDT</span>
                        </label>
                    </div>
                </div>

                <!-- Aktywna sesja -->
                <div class="card-block">
                    <h2><i class="fa-solid fa-shield" aria-hidden="true"></i> Informacje o Sesji</h2>
                    <div class="text-xs text-muted mt-sm flex-col gap-xs">
                        <div><i class="fa-solid fa-network-wired"></i> Adres IP: 192.168.1.42 (Baza Poznań)</div>
                        <div><i class="fa-solid fa-clock"></i> Zalogowano: Dzisiaj, 07:15</div>
                        <div><i class="fa-solid fa-fingerprint"></i> Sesja PHP: Zabezpieczona (HttpOnly, SameSite)</div>
                    </div>
                </div>

            </aside>

        </div>
