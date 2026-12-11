import http from 'k6/http';
import exec from 'k6/execution';
import { check, sleep } from 'k6';

const BASE_URL = (__ENV.BASE_URL || 'http://laravel.test').replace(/\/$/, '');
const PATIENT_IDS = (__ENV.PATIENT_IDS || '')
    .split(',')
    .map((id) => parseInt(id.trim(), 10))
    .filter((id) => !Number.isNaN(id) && id > 0);
const COLLISION_PATIENT_ID = parseInt(__ENV.COLLISION_PATIENT_ID || '0', 10);
const PREAUTH_COOKIES = (() => {
    try {
        return __ENV.SESSIONS_JSON ? JSON.parse(__ENV.SESSIONS_JSON) : [];
    } catch (_e) {
        return [];
    }
})();

export const options = {
    noCookiesReset: true,
    scenarios: {
        polling_screens: {
            executor: 'constant-vus',
            vus: 15,
            duration: '60s',
            exec: 'pollWaitingRoom',
        },
        concurrent_checkins: {
            executor: 'constant-vus',
            vus: 4,
            duration: '30s',
            exec: 'performCheckIn',
        },
    },
    thresholds: {
        'http_req_duration{endpoint:poll}': ['p(95)<300'],
        'http_req_duration{endpoint:checkin}': ['p(95)<300'],
        http_req_failed: ['rate<0.01'],
        checks: ['rate>0.99'],
    },
};

const vuState = {};

function decodeHtmlEntities(raw) {
    return raw
        .replace(/&quot;/g, '"')
        .replace(/&#039;/g, "'")
        .replace(/&apos;/g, "'")
        .replace(/&amp;/g, '&')
        .replace(/&lt;/g, '<')
        .replace(/&gt;/g, '>');
}

function extractCsrf(html) {
    const match = html.match(/name="csrf-token"\s+content="([^"]+)"/);
    return match ? match[1] : null;
}

function extractUpdatePath(html) {
    const match = html.match(/data-update-uri="([^"]+)"/);
    if (!match) {
        return '/livewire/update';
    }

    const raw = match[1];
    const pathMatch = raw.match(/^https?:\/\/[^/]+(\/.*)$/);
    return pathMatch ? pathMatch[1] : raw;
}

function extractSnapshots(html) {
    const snapshots = {};
    const regex = /wire:snapshot="([^"]+)"/g;
    let match;

    while ((match = regex.exec(html)) !== null) {
        const rawJson = decodeHtmlEntities(match[1]);
        try {
            const parsed = JSON.parse(rawJson);
            const name = parsed && parsed.memo ? parsed.memo.name : null;
            if (name) {
                snapshots[name] = rawJson;
            }
        } catch (_err) {
            // Ignore malformed snippet if any
        }
    }

    return snapshots;
}

function authenticateAndLoadWaitingRoom(email, staggerSeconds, cookieIndex) {
    if (staggerSeconds > 0) {
        sleep(staggerSeconds);
    }

    const preauthSessionValue = PREAUTH_COOKIES.length > 0 ? PREAUTH_COOKIES[cookieIndex % PREAUTH_COOKIES.length] : null;

    if (preauthSessionValue) {
        http.cookieJar().set(BASE_URL, 'san-francisco-de-asis-session', preauthSessionValue);
    } else {
        const loginPage = http.get(`${BASE_URL}/vet/login`, { tags: { endpoint: 'auth' } });
        check(loginPage, { 'login page 200': (r) => r.status === 200 });

        const csrf = extractCsrf(loginPage.body);
        const updatePath = extractUpdatePath(loginPage.body);
        const loginSnapshots = extractSnapshots(loginPage.body);
        const loginSnap = loginSnapshots['Filament\\Auth\\Pages\\Login'];

        const authRes = http.post(
            `${BASE_URL}${updatePath}`,
            JSON.stringify({
                _token: csrf,
                components: [
                    {
                        snapshot: loginSnap,
                        updates: {
                            'data.email': email,
                            'data.password': 'password',
                        },
                        calls: [
                            {
                                path: '',
                                method: 'authenticate',
                                params: [],
                            },
                        ],
                    },
                ],
            }),
            {
                headers: {
                    'X-Livewire': 'true',
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                },
                tags: { endpoint: 'auth' },
            },
        );

        check(authRes, { 'authenticate 200': (r) => r.status === 200 });
    }

    const wrPage = http.get(`${BASE_URL}/vet/waiting-room`, {
        tags: { endpoint: 'auth' },
    });
    check(wrPage, {
        'waiting room page 200': (r) => r.status === 200 && !String(r.url).includes('/login'),
    });

    const wrCsrf = extractCsrf(wrPage.body);
    const wrUpdatePath = extractUpdatePath(wrPage.body);
    const snapshots = extractSnapshots(wrPage.body);

    const doctorMatches = [...wrPage.body.matchAll(/<option value="(\d+)">Dr\. Carga/g)];
    const doctorIds = doctorMatches.map((m) => parseInt(m[1], 10));

    const serviceMatch = wrPage.body.match(/selectService\((\d+)\)"[\s\S]{0,200}?Consulta general \(Carga\)/);
    const clinicalServiceId = serviceMatch ? parseInt(serviceMatch[1], 10) : null;

    return {
        csrf: wrCsrf,
        updatePath: wrUpdatePath,
        boardSnapshot: snapshots['waiting-room.waiting-room-board'] || null,
        checkInSnapshot: snapshots['waiting-room.quick-check-in'] || null,
        doctorIds,
        clinicalServiceId,
    };
}

export function pollWaitingRoom() {
    const scenarioVu = exec.vu.idInInstance;
    const key = `poll_${scenarioVu}`;

    if (!vuState[key]) {
        const email =
            scenarioVu <= 10
                ? `load-recep-${((scenarioVu - 1) % 2) + 1}@sfa.test`
                : `load-doc-${((scenarioVu - 11) % 4) + 1}@sfa.test`;
        vuState[key] = authenticateAndLoadWaitingRoom(email, (scenarioVu - 1) * 0.15, scenarioVu - 1);
    }

    const state = vuState[key];

    const res = http.post(
        `${BASE_URL}${state.updatePath}`,
        JSON.stringify({
            _token: state.csrf,
            components: [
                {
                    snapshot: state.boardSnapshot,
                    updates: {},
                    calls: [],
                },
            ],
        }),
        {
            headers: {
                'X-Livewire': 'true',
                'Content-Type': 'application/json',
                Accept: 'application/json',
            },
            tags: { endpoint: 'poll' },
        },
    );

    const ok = check(res, {
        'poll status 200': (r) => r.status === 200,
        'poll returns fresh snapshot': (r) => {
            try {
                const body = r.json();
                return Boolean(body && body.components && body.components[0] && body.components[0].snapshot);
            } catch (_e) {
                return false;
            }
        },
    });

    if (ok) {
        state.boardSnapshot = res.json('components.0.snapshot');
    }

    sleep(5);
}

export function performCheckIn() {
    const scenarioVu = exec.vu.idInInstance;
    const key = `checkin_${scenarioVu}`;

    if (!vuState[key]) {
        const email = `load-recep-${((scenarioVu - 1) % 2) + 1}@sfa.test`;
        vuState[key] = authenticateAndLoadWaitingRoom(email, (scenarioVu - 1) * 0.15, 14 + scenarioVu);
    }

    const state = vuState[key];
    const doctorId = state.doctorIds.length > 0 ? state.doctorIds[(scenarioVu + __ITER) % state.doctorIds.length] : null;
    const serviceId = state.clinicalServiceId;

    let patientId = null;

    if (__ITER === 0 && scenarioVu === 1 && COLLISION_PATIENT_ID > 0) {
        // Controlled duplicate active entry collision check (BR-18): must return clean 200 validation without 5xx.
        patientId = COLLISION_PATIENT_ID;
    } else if (PATIENT_IDS.length > 0) {
        const index = ((scenarioVu - 1) * 35 + __ITER) % PATIENT_IDS.length;
        patientId = PATIENT_IDS[index];
    }

    if (patientId && serviceId && state.checkInSnapshot) {
        const res = http.post(
            `${BASE_URL}${state.updatePath}`,
            JSON.stringify({
                _token: state.csrf,
                components: [
                    {
                        snapshot: state.checkInSnapshot,
                        updates: {
                            patientId,
                            serviceId,
                            priority: 1,
                            doctorId,
                        },
                        calls: [
                            {
                                path: '',
                                method: 'submit',
                                params: [],
                            },
                        ],
                    },
                ],
            }),
            {
                headers: {
                    'X-Livewire': 'true',
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                },
                tags: { endpoint: 'checkin' },
            },
        );

        const ok = check(res, {
            'checkin status 200': (r) => r.status === 200,
            'checkin returns snapshot': (r) => {
                try {
                    const body = r.json();
                    return Boolean(body && body.components && body.components[0] && body.components[0].snapshot);
                } catch (_e) {
                    return false;
                }
            },
        });

        if (ok) {
            state.checkInSnapshot = res.json('components.0.snapshot');
        }
    }

    sleep(1.5);
}
