<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LeadController extends Controller
{
    private function query(Request $request)
    {
        return Lead::query()
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->query('type'), fn ($q, $t) => $q->where('type', $t))
            ->when($request->query('q'), fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%")->orWhere('reference', 'like', "%{$term}%")));
    }

    public function index(Request $request)
    {
        return view('admin.leads.index', [
            'leads' => $this->query($request)->with('itinerary')->latest()->paginate(30)->withQueryString(),
            'counts' => Lead::selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status'),
        ]);
    }

    public function show(Lead $lead)
    {
        return view('admin.leads.show', [
            'lead' => $lead->load('itinerary', 'experience', 'assignee'),
            'stops' => $lead->planStops(),
            'users' => User::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, Lead $lead)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Lead::STATUSES))],
            'notes' => ['nullable', 'string', 'max:10000'],
            'assigned_to' => ['nullable', 'exists:users,id'],
        ]);
        $lead->update($data);

        return back()->with('status', 'Lead updated.');
    }

    public function destroy(Lead $lead)
    {
        $lead->delete();

        return redirect()->route('admin.leads.index')->with('status', 'Lead deleted.');
    }

    public function export(Request $request): StreamedResponse
    {
        $leads = $this->query($request)->latest()->get();

        return response()->streamDownload(function () use ($leads) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Reference', 'Date', 'Type', 'Status', 'Name', 'Email', 'Phone', 'Country', 'Month', 'Nights', 'Adults', 'Children', 'Budget', 'Interests', 'Plan', 'Message', 'Asked about', 'Heard about us', 'Source', 'UTM']);
            foreach ($leads as $l) {
                // Anything a visitor typed that starts with = + - @ would run as a formula in Excel: prefix it.
                fputcsv($out, array_map(fn ($v) => is_string($v) && preg_match('/^([=@\t\r]|[+\-](?![\d\s()]+$))/', $v) ? "'".$v : $v, [
                    $l->reference, $l->created_at, $l->type, $l->status, $l->name, $l->email, $l->phone, $l->country,
                    $l->travel_month, $l->nights, $l->adults, $l->children, $l->budget, implode(', ', $l->interests ?? []),
                    $l->planStops()->map(fn ($s) => $s['destination'].' ('.$s['nights'].'n)')->implode(' → '),
                    $l->message, $l->context, $l->heard_about, $l->source_url, json_encode($l->utm),
                ]));
            }
            fclose($out);
        }, 'india-chalk-leads-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }
}
