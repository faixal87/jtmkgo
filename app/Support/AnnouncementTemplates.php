<?php

namespace App\Support;

class AnnouncementTemplates
{
    /**
     * Built-in announcement email templates. Every template shares the same
     * premium burgundy-and-white shell so all system emails look consistent.
     *
     * Tokens:
     * - `[LABEL]`  — admin-fillable blanks, auto-converted to form fields on
     *   the announcement page (long fields: MESEJ/KANDUNGAN/CATATAN/UCAPAN).
     * - `{name}`   — replaced with each recipient's name at send time.
     * - `{photo}`  — replaced with the recipient's embedded profile photo.
     *
     * @return array<int, array{key: string, label: string, subject: string, html: string}>
     */
    public static function all(): array
    {
        return [
            [
                'key' => 'maintenance',
                'label' => 'Penyelenggaraan Sistem (Maintenance)',
                'subject' => 'Notis Penyelenggaraan Sistem - JTMK Go!',
                'html' => self::shell(
                    badge: 'Penyelenggaraan Berjadual',
                    heading: 'Sistem JTMK Go! akan menjalani penyelenggaraan',
                    body: <<<'HTML'
                        <p style="margin:0 0 14px;font-size:15px;line-height:1.7;color:#5C4B50;">Assalamualaikum / Salam sejahtera {name},</p>
                        <p style="margin:0 0 14px;font-size:15px;line-height:1.7;color:#5C4B50;">Dimaklumkan bahawa Sistem JTMK Go! akan menjalani penyelenggaraan berjadual pada:</p>
                        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse;margin-bottom:14px;">
                            <tr>
                                <td style="padding:10px 0;font-size:13px;font-weight:700;color:#96707D;width:38%;border-bottom:1px solid #F0E2E6;">Tarikh</td>
                                <td style="padding:10px 0;font-size:14px;font-weight:700;color:#2A1A1F;border-bottom:1px solid #F0E2E6;">[TARIKH]</td>
                            </tr>
                            <tr>
                                <td style="padding:10px 0;font-size:13px;font-weight:700;color:#96707D;">Waktu</td>
                                <td style="padding:10px 0;font-size:14px;font-weight:700;color:#2A1A1F;">[MASA MULA] hingga [MASA TAMAT]</td>
                            </tr>
                        </table>
                        <p style="margin:0 0 14px;font-size:15px;line-height:1.7;color:#5C4B50;">Sepanjang tempoh ini, sistem tidak akan dapat diakses. Sila pastikan sebarang kerja yang belum disimpan diselesaikan sebelum waktu penyelenggaraan bermula.</p>
                        <p style="margin:0;font-size:15px;line-height:1.7;color:#5C4B50;">Kami memohon maaf di atas sebarang kesulitan yang dialami.</p>
                        HTML,
                ),
            ],
            [
                'key' => 'downtime',
                'label' => 'Sistem Tidak Boleh Diakses (Downtime)',
                'subject' => 'Notis: Sistem JTMK Go! Tidak Boleh Diakses',
                'html' => self::shell(
                    badge: 'Gangguan Sistem',
                    heading: 'Sistem JTMK Go! tidak dapat diakses buat sementara waktu',
                    body: <<<'HTML'
                        <p style="margin:0 0 14px;font-size:15px;line-height:1.7;color:#5C4B50;">Assalamualaikum / Salam sejahtera {name},</p>
                        <p style="margin:0 0 14px;font-size:15px;line-height:1.7;color:#5C4B50;">Dimaklumkan bahawa Sistem JTMK Go! sedang mengalami gangguan teknikal dan tidak dapat diakses buat sementara waktu bermula [TARIKH/MASA].</p>
                        <p style="margin:0 0 14px;font-size:15px;line-height:1.7;color:#5C4B50;">Pasukan teknikal sedang berusaha menyelesaikan isu ini secepat mungkin. Notis lanjut akan dihantar sebaik sistem kembali beroperasi seperti biasa.</p>
                        <p style="margin:0;font-size:15px;line-height:1.7;color:#5C4B50;">Kami memohon maaf di atas sebarang kesulitan yang dialami.</p>
                        HTML,
                ),
            ],
            [
                'key' => 'peringatan',
                'label' => 'Peringatan Tugasan / Tarikh Akhir',
                'subject' => 'Peringatan: [PERKARA] - JTMK Go!',
                'html' => self::shell(
                    badge: 'Peringatan',
                    heading: 'Peringatan: [PERKARA]',
                    body: <<<'HTML'
                        <p style="margin:0 0 14px;font-size:15px;line-height:1.7;color:#5C4B50;">Assalamualaikum / Salam sejahtera {name},</p>
                        <p style="margin:0 0 14px;font-size:15px;line-height:1.7;color:#5C4B50;">Ini adalah peringatan mesra mengenai perkara berikut:</p>
                        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse;margin-bottom:14px;">
                            <tr>
                                <td style="padding:10px 0;font-size:13px;font-weight:700;color:#96707D;width:38%;border-bottom:1px solid #F0E2E6;">Perkara</td>
                                <td style="padding:10px 0;font-size:14px;font-weight:700;color:#2A1A1F;border-bottom:1px solid #F0E2E6;">[PERKARA]</td>
                            </tr>
                            <tr>
                                <td style="padding:10px 0;font-size:13px;font-weight:700;color:#96707D;">Tarikh Akhir</td>
                                <td style="padding:10px 0;font-size:14px;font-weight:700;color:#2A1A1F;">[TARIKH AKHIR]</td>
                            </tr>
                        </table>
                        <p style="margin:0 0 14px;font-size:15px;line-height:1.7;color:#5C4B50;white-space:pre-line;">[MESEJ]</p>
                        <p style="margin:0;font-size:15px;line-height:1.7;color:#5C4B50;">Sila ambil tindakan sewajarnya melalui sistem JTMK Go!. Terima kasih.</p>
                        HTML,
                ),
            ],
            [
                'key' => 'profil',
                'label' => 'Kemas Kini Maklumat Profil',
                'subject' => 'Sila Kemas Kini Maklumat Profil Anda - JTMK Go!',
                'html' => self::shell(
                    badge: 'Tindakan Diperlukan',
                    heading: 'Sila kemas kini maklumat profil anda',
                    body: <<<'HTML'
                        <p style="margin:0 0 14px;font-size:15px;line-height:1.7;color:#5C4B50;">Assalamualaikum / Salam sejahtera {name},</p>
                        <p style="margin:0 0 14px;font-size:15px;line-height:1.7;color:#5C4B50;">Semakan mendapati maklumat profil anda dalam Sistem JTMK Go! belum lengkap atau perlu dikemas kini (contohnya nombor telefon, gambar profil, atau maklumat jawatan).</p>
                        <p style="margin:0 0 14px;font-size:15px;line-height:1.7;color:#5C4B50;white-space:pre-line;">[CATATAN]</p>
                        <p style="margin:0;font-size:15px;line-height:1.7;color:#5C4B50;">Sila log masuk ke JTMK Go! dan kemas kini profil anda sebelum <strong style="color:#2A1A1F;">[TARIKH AKHIR]</strong>. Terima kasih atas kerjasama anda.</p>
                        HTML,
                ),
            ],
            [
                'key' => 'hari_jadi',
                'label' => 'Ucapan Hari Jadi (dengan gambar staf)',
                'subject' => 'Selamat Hari Jadi, {name}!',
                'html' => self::shell(
                    badge: 'Ucapan Hari Jadi',
                    heading: 'Selamat Hari Jadi, {name}!',
                    body: <<<'HTML'
                        {photo}
                        <p style="margin:0 0 14px;font-size:15px;line-height:1.7;color:#5C4B50;text-align:center;">Seluruh warga JTMK POLIMAS mengucapkan <strong style="color:#701A33;">Selamat Hari Jadi</strong> kepada anda. Semoga panjang umur, sihat sejahtera dan terus cemerlang dalam kerjaya.</p>
                        <p style="margin:0;font-size:15px;line-height:1.7;color:#5C4B50;text-align:center;font-style:italic;white-space:pre-line;">[UCAPAN]</p>
                        HTML,
                ),
            ],
            [
                'key' => 'hari_raya',
                'label' => 'Salam Hari Raya Aidilfitri',
                'subject' => 'Salam Aidilfitri daripada Warga JTMK',
                'html' => self::shell(
                    badge: 'Salam Perayaan',
                    heading: 'Selamat Hari Raya Aidilfitri [TAHUN]',
                    body: <<<'HTML'
                        <p style="margin:0 0 14px;font-size:15px;line-height:1.7;color:#5C4B50;">Assalamualaikum {name},</p>
                        <p style="margin:0 0 14px;font-size:15px;line-height:1.7;color:#5C4B50;">Seluruh warga JTMK POLIMAS mengucapkan <strong style="color:#701A33;">Selamat Hari Raya Aidilfitri, Maaf Zahir dan Batin</strong>.</p>
                        <p style="margin:0 0 14px;font-size:15px;line-height:1.7;color:#5C4B50;font-style:italic;white-space:pre-line;">[UCAPAN]</p>
                        <p style="margin:0;font-size:15px;line-height:1.7;color:#5C4B50;">Semoga Syawal ini membawa keberkatan dan mengeratkan lagi silaturahim antara kita semua.</p>
                        HTML,
                ),
            ],
            [
                'key' => 'cuti_umum',
                'label' => 'Notis Cuti Umum / Cuti Am',
                'subject' => 'Notis Cuti Umum - JTMK Go!',
                'html' => self::shell(
                    badge: 'Notis Cuti',
                    heading: 'Notis Cuti: [NAMA CUTI]',
                    body: <<<'HTML'
                        <p style="margin:0 0 14px;font-size:15px;line-height:1.7;color:#5C4B50;">Assalamualaikum / Salam sejahtera {name},</p>
                        <p style="margin:0 0 14px;font-size:15px;line-height:1.7;color:#5C4B50;">Dimaklumkan jabatan akan bercuti sempena [NAMA CUTI] seperti berikut:</p>
                        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse;margin-bottom:14px;">
                            <tr>
                                <td style="padding:10px 0;font-size:13px;font-weight:700;color:#96707D;width:38%;border-bottom:1px solid #F0E2E6;">Tarikh Cuti</td>
                                <td style="padding:10px 0;font-size:14px;font-weight:700;color:#2A1A1F;border-bottom:1px solid #F0E2E6;">[TARIKH MULA] hingga [TARIKH TAMAT]</td>
                            </tr>
                            <tr>
                                <td style="padding:10px 0;font-size:13px;font-weight:700;color:#96707D;">Beroperasi Semula</td>
                                <td style="padding:10px 0;font-size:14px;font-weight:700;color:#2A1A1F;">[TARIKH BEROPERASI SEMULA]</td>
                            </tr>
                        </table>
                        <p style="margin:0;font-size:15px;line-height:1.7;color:#5C4B50;">Sebarang urusan melalui sistem akan diproses selepas jabatan beroperasi semula. Kami memohon maaf di atas sebarang kesulitan.</p>
                        HTML,
                ),
            ],
            [
                'key' => 'custom',
                'label' => 'Custom / Kosong',
                'subject' => '[TAJUK] - JTMK Go!',
                'html' => self::shell(
                    badge: 'Pengumuman',
                    heading: '[TAJUK]',
                    body: <<<'HTML'
                        <p style="margin:0 0 14px;font-size:15px;line-height:1.7;color:#5C4B50;">Assalamualaikum / Salam sejahtera {name},</p>
                        <p style="margin:0;font-size:15px;line-height:1.7;color:#5C4B50;white-space:pre-line;">[MESEJ]</p>
                        HTML,
                ),
            ],
        ];
    }

    public static function find(string $key): ?array
    {
        foreach (self::all() as $template) {
            if ($template['key'] === $key) {
                return $template;
            }
        }

        return null;
    }

    public static function organizationChartUpdate(): array
    {
        return [
            'key' => 'organization_chart_update',
            'label' => 'Kemas Kini Carta Organisasi JTMK',
            'subject' => 'Carta Organisasi JTMK Baharu: Kenali Track dan Shortcode Anda | JTMK Go!',
            'html' => self::shell(
                badge: 'Kemas Kini JTMK Go!',
                heading: 'Kenali Carta Organisasi JTMK yang baharu',
                body: <<<'HTML'
                    <p style="margin:0 0 14px;font-size:15px;line-height:1.7;color:#5C4B50;">Assalamualaikum dan salam sejahtera {name},</p>
                    <p style="margin:0 0 16px;font-size:15px;line-height:1.7;color:#5C4B50;">Carta Organisasi JTMK kini tersedia dalam <strong>Sistem JTMK Go!</strong> untuk memudahkan warga jabatan mengenali susunan staf, melihat foto rakan sekerja dan menyemak track masing-masing.</p>
                    <h2 style="margin:20px 0 10px;font-size:17px;color:#701A33;">Apa yang boleh anda lakukan?</h2>
                    <ul style="margin:0 0 20px;padding-left:22px;font-size:14px;line-height:1.8;color:#5C4B50;">
                        <li><strong>Cari nama atau shortcode</strong> pada carta, contohnya <strong>FAI</strong>, untuk mencari staf dengan cepat.</li>
                        <li><strong>Semak track anda</strong>: Software Application Development atau Web Design.</li>
                        <li><strong>Klik kad staf</strong> untuk melihat foto, gred, jawatan dan maklumat hubungan, kemudian buka <strong>Staff Directory</strong> untuk profil penuh.</li>
                        <li>Pilih paparan <strong>Simple</strong> atau <strong>Kompak</strong>, cetak pada A4/A3, atau muat turun <strong>PDF dan PNG</strong> dengan pilihan sesi, semester, tahun dan font.</li>
                    </ul>
                    <p style="margin:0 0 12px;font-size:14px;line-height:1.7;color:#5C4B50;">Berikut ialah paparan terperinci carta organisasi semasa. Klik gambar atau butang di bawah untuk membuka carta dalam sistem.</p>
                    <a href="https://go.jtmkpolimas.com/staff-directory/organization-chart" style="display:block;text-decoration:none;"><img src="{orgchart_cid}" alt="Carta Organisasi JTMK — paparan terperinci" width="580" style="display:block;width:100%;max-width:580px;height:auto;border:1px solid #EADCE1;border-radius:10px;"></a>
                    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin:20px 0;background:#F9EDF1;border:1px solid #EADCE1;border-radius:10px;"><tr><td style="padding:16px;font-size:14px;line-height:1.7;color:#5C4B50;"><strong style="color:#701A33;">Lampiran PDF</strong><br>Carta Organisasi JTMK — Paparan Simple (A3, landskap).<br>Buka fail <strong>Carta-Organisasi-JTMK-Simple.pdf</strong> yang dilampirkan bersama e-mel ini untuk rujukan atau cetakan.</td></tr></table>
                    <p style="margin:0 0 18px;font-size:15px;line-height:1.7;color:#5C4B50;">Jom log masuk, lihat gambar anda, cuba carian shortcode dan semak maklumat dalam Staff Directory. Anda juga boleh mengemas kini maklumat profil melalui menu <strong>Profile</strong>. Jika maklumat atau kedudukan track perlu dibetulkan, maklumkan kepada pentadbir JTMK.</p>
                    <table role="presentation" cellspacing="0" cellpadding="0" style="margin:0 0 14px;"><tr><td style="border-radius:8px;background:#701A33;"><a href="https://go.jtmkpolimas.com/staff-directory/organization-chart" style="display:inline-block;padding:14px 22px;color:#ffffff;font-size:14px;font-weight:700;text-decoration:none;">Log masuk &amp; lihat carta organisasi</a></td></tr></table>
                    <p style="margin:0;font-size:13px;line-height:1.7;color:#96707D;"><a href="https://go.jtmkpolimas.com/staff-directory" style="color:#701A33;">Buka Staff Directory</a> &nbsp;·&nbsp; <a href="https://go.jtmkpolimas.com/profile" style="color:#701A33;">Kemas kini profil</a><br>Terima kasih atas kerjasama semua warga JTMK.</p>
                    HTML,
            ),
        ];
    }

    public static function landingPageUpdate(): array
    {
        return [
            'key' => 'landing_page_update',
            'label' => 'Laman Utama JTMK Go! Baharu',
            'subject' => 'Laman Utama JTMK Go! Kini Berwajah Baharu: Staf, Penasihat Akademik dan Subjek',
            'html' => self::shell(
                badge: 'Kemas Kini JTMK Go!',
                heading: 'Kenali laman utama JTMK Go! yang baharu',
                body: <<<'HTML'
                    <p style="margin:0 0 14px;font-size:15px;line-height:1.7;color:#5C4B50;">Assalamualaikum dan salam sejahtera {name},</p>
                    <p style="margin:0 0 16px;font-size:15px;line-height:1.7;color:#5C4B50;">Laman utama <strong>JTMK Go!</strong> kini berwajah baharu. Maklumat jabatan boleh dilihat terus di satu tempat, <strong>tanpa perlu log masuk</strong>. Alamatnya pun mudah diingat: <a href="https://jtmkpolimas.com" style="color:#701A33;font-weight:700;">jtmkpolimas.com</a></p>
                    <h2 style="margin:26px 0 6px;font-size:17px;color:#701A33;">1. Carta Organisasi</h2>
                    <p style="margin:0 0 12px;font-size:14px;line-height:1.7;color:#5C4B50;">Buka tab <strong>Our People</strong> untuk melihat staf mengikut track, mencari nama, dan klik gambar untuk paparan lebih besar.</p>
                    <a href="https://go.jtmkpolimas.com/#organization" style="display:block;text-decoration:none;"><img src="{chart_cid}" alt="Tab Our People: carta organisasi JTMK mengikut track" width="580" style="display:block;width:100%;max-width:580px;height:auto;border:1px solid #EADCE1;border-radius:10px;"></a>
                    <p style="margin:10px 0 0;font-size:14px;line-height:1.7;"><a href="https://go.jtmkpolimas.com/#organization" style="color:#701A33;font-weight:700;">Lihat carta organisasi</a></p>
                    <h2 style="margin:26px 0 6px;font-size:17px;color:#701A33;">2. Penasihat Akademik</h2>
                    <p style="margin:0 0 12px;font-size:14px;line-height:1.7;color:#5C4B50;">Buka tab <strong>Academic Advisors</strong> dan cari kelas untuk mengetahui penasihat akademiknya.</p>
                    <a href="https://go.jtmkpolimas.com/#advisors" style="display:block;text-decoration:none;"><img src="{advisors_cid}" alt="Tab Academic Advisors: penasihat akademik mengikut semester dan kelas" width="580" style="display:block;width:100%;max-width:580px;height:auto;border:1px solid #EADCE1;border-radius:10px;"></a>
                    <p style="margin:10px 0 0;font-size:14px;line-height:1.7;"><a href="https://go.jtmkpolimas.com/#advisors" style="color:#701A33;font-weight:700;">Lihat penasihat akademik</a></p>
                    <h2 style="margin:26px 0 6px;font-size:17px;color:#701A33;">3. Subjek Ditawarkan</h2>
                    <p style="margin:0 0 12px;font-size:14px;line-height:1.7;color:#5C4B50;">Buka tab <strong>Subjects Offered</strong> untuk menyemak subjek semester semasa, berserta kelas yang terlibat.</p>
                    <a href="https://go.jtmkpolimas.com/#subjects" style="display:block;text-decoration:none;"><img src="{subjects_cid}" alt="Tab Subjects Offered: subjek semester semasa mengikut semester" width="580" style="display:block;width:100%;max-width:580px;height:auto;border:1px solid #EADCE1;border-radius:10px;"></a>
                    <p style="margin:10px 0 0;font-size:14px;line-height:1.7;"><a href="https://go.jtmkpolimas.com/#subjects" style="color:#701A33;font-weight:700;">Lihat subjek ditawarkan</a></p>
                    <p style="margin:26px 0 18px;font-size:15px;line-height:1.7;color:#5C4B50;">Laman ini sesuai dibuka di komputer dan telefon, dan pautannya boleh dikongsi dengan pelajar. Untuk modul staf, klik <strong>Log in</strong> di bahagian atas laman seperti biasa.</p>
                    <table role="presentation" cellspacing="0" cellpadding="0" style="margin:0 0 14px;"><tr><td style="border-radius:8px;background:#701A33;"><a href="https://jtmkpolimas.com" style="display:inline-block;padding:14px 22px;color:#ffffff;font-size:14px;font-weight:700;text-decoration:none;">Buka jtmkpolimas.com</a></td></tr></table>
                    <p style="margin:0;font-size:13px;line-height:1.7;color:#96707D;">Jika ada maklumat yang perlu dibetulkan, maklumkan kepada pentadbir JTMK. Terima kasih atas kerjasama semua warga JTMK.</p>
                    HTML,
            ),
        ];
    }

    public static function personalize(string $text, string $recipientName): string
    {
        return str_replace('{name}', $recipientName, $text);
    }

    /**
     * The single premium shell every announcement email uses: deep burgundy
     * on white with serif display headings, so all system emails share one
     * consistent identity.
     */
    private static function shell(string $badge, string $heading, string $body): string
    {
        $burgundy = '#701A33';
        $burgundyDark = '#4E1223';
        $burgundySoft = '#F9EDF1';
        $ink = '#2A1A1F';
        $cream = '#F6F1EE';

        return <<<HTML
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin:0;padding:0;background:{$cream};font-family:'Segoe UI',Helvetica,Arial,sans-serif;color:{$ink};">
                <tr>
                    <td align="center" style="padding:32px 14px;">
                        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:640px;background:#ffffff;border-radius:18px;overflow:hidden;border:1px solid #EADCE1;">
                            <tr>
                                <td style="background:{$burgundy};padding:26px 30px;color:#ffffff;border-bottom:4px solid {$burgundyDark};">
                                    <div style="font-family:Georgia,'Times New Roman',serif;font-size:24px;font-weight:700;letter-spacing:1.5px;">JTMK GO!</div>
                                    <div style="margin-top:5px;font-size:12.5px;letter-spacing:.6px;color:#EDD3DC;">Jabatan Teknologi Maklumat &amp; Komunikasi &middot; POLIMAS</div>
                                </td>
                            </tr>
                            <tr>
                                <td style="padding:30px;">
                                    <div style="display:inline-block;margin-bottom:16px;border-radius:999px;background:{$burgundySoft};color:{$burgundy};font-size:11.5px;font-weight:800;letter-spacing:.8px;padding:8px 14px;text-transform:uppercase;">{$badge}</div>
                                    <h1 style="margin:0 0 16px;font-family:Georgia,'Times New Roman',serif;font-size:23px;line-height:1.35;color:{$ink};font-weight:700;">{$heading}</h1>
                                    {$body}
                                </td>
                            </tr>
                            <tr>
                                <td style="padding:18px 30px;background:#FBF7F8;border-top:1px solid #F0E2E6;font-size:12px;line-height:1.6;color:#96707D;">
                                    E-mel ini dijana secara automatik oleh Sistem JTMK Go!. Sila jangan balas e-mel ini. Untuk sebarang pertanyaan, sila hubungi pentadbir sistem JTMK.
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
            HTML;
    }
}
