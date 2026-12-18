<?php

namespace App\Http\Controllers;

use App\Models\UsulanPsn;
use App\Models\UsulanTinjauanLampiran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Catatan PMO untuk pengusul di SIF (ERD Integrasi 18 Des 2026, POST /{kode}/penilaian): catatan per isian (field_notes)
 * dan tinjauan per lampiran (attachment_reviews). Disimpan di SIRENDA, terkirim bersama hasil penilaian.
 * Otorisasi: UsulanPsnPolicy::update. Setiap perubahan tercatat di audit_log (Auditable).
 */
class TinjauanSifController extends Controller
{
    /** PUT /perencanaan/{usulan}/catatan-isian -- simpan seluruh catatan (catatan kosong = dihapus). */
    public function catatan(Request $r, UsulanPsn $usulan)
    {
        Gate::authorize('update', $usulan);
        abort_unless($usulan->psi, 404);
        $maks = (int) config('psn_dashboard.psi.sif.catatan_maks');
        $d = $r->validate([
            'catatan' => ['nullable', 'array', 'max:100'],
            'catatan.*.path' => ['required', 'string', 'max:150', 'distinct', 'regex:/^(data_umum|profil_psn|rincian_usulan|rincian_tambahan|kesiapan|surat|proyek|proyek_list|penandatangan)(\.[A-Za-z0-9_]+){0,5}$/'],
            'catatan.*.catatan' => ['nullable', 'string', 'max:'.$maks],
        ], ['catatan.*.path.regex' => 'Path isian :input tidak dikenal (contoh: data_umum.klaster, data_umum.infomemo.eirr).'], ['catatan.*.catatan' => 'catatan']);

        $isi = collect($d['catatan'] ?? [])->filter(fn ($c) => filled($c['catatan'] ?? null))->keyBy('path');
        DB::transaction(function () use ($usulan, $isi) {
            $usulan->catatanIsian()->whereNotIn('path', $isi->keys()->all())->get()->each->delete();
            foreach ($isi as $path => $c) {
                $usulan->catatanIsian()->updateOrCreate(['path' => $path], ['catatan' => trim($c['catatan'])]);
            }
        });

        return redirect()->route('perencanaan.show', [$usulan, 'tab' => 'penilaian'])->withFragment('h-catatan-sif')
            ->with('status', "Catatan per isian disimpan ({$isi->count()} isian). Catatan terkirim ke SIF bersama hasil penilaian.");
    }

    /** PUT /perencanaan/{usulan}/tinjauan-lampiran -- status & catatan per lampiran SIF. */
    public function lampiran(Request $r, UsulanPsn $usulan)
    {
        Gate::authorize('update', $usulan);
        abort_unless($usulan->psi, 404);
        $idSif = $usulan->dokumen()->whereNotNull('sif_lampiran_id')->pluck('sif_lampiran_id')->map(fn ($v) => (int) $v)->all();
        $d = $r->validate([
            'lampiran' => ['required', 'array'],
            'lampiran.*.id' => ['required', 'integer', 'distinct', Rule::in($idSif)],
            'lampiran.*.review_status' => ['required', Rule::in(array_keys(UsulanTinjauanLampiran::STATUS))],
            'lampiran.*.review_note' => ['nullable', 'string', 'max:'.(int) config('psn_dashboard.psi.sif.catatan_maks')],
        ], [], ['lampiran.*.review_note' => 'catatan lampiran']);

        DB::transaction(function () use ($usulan, $d) {
            foreach ($d['lampiran'] as $l) {
                $t = $usulan->tinjauanLampiran()->firstOrNew(['sif_lampiran_id' => $l['id']]);
                $t->fill(['review_status' => $l['review_status'], 'review_note' => filled($l['review_note'] ?? null) ? trim($l['review_note']) : null]);
                $t->isDirty() && $t->save();
            }
        });

        return redirect()->route('perencanaan.show', [$usulan, 'tab' => 'penilaian'])->withFragment('h-lampiran-sif')
            ->with('status', 'Tinjauan lampiran disimpan. Status terkirim ke SIF bersama hasil penilaian.');
    }
}
