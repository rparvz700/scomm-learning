@props(['table'])
@php
    $badge = ['open' => ['info', 'survey_state_open'], 'upcoming' => ['neutral', 'survey_state_upcoming'], 'closed' => ['neutral', 'survey_state_closed'], 'done' => ['success', 'survey_state_done'], 'not_attended' => ['neutral', 'survey_state_not_attended']];
@endphp
<div class="sv-wrap space-y-4">
    <p class="text-sm text-muted">{{ __('ui.sessions.surveys_intro') }}</p>
    <div data-live-table class="space-y-4">
        <x-ui.table-search name="sq" page-name="sp" :filters="['status', 'kind']" :total="$table->total()">
            <x-ui.select name="status" aria-label="{{ __('ui.sessions.sv_filter_status') }}" onchange="this.form.requestSubmit()">
                <option value="">{{ __('ui.sessions.sv_all_status') }}</option>
                <option value="pending" @selected(request('status') === 'pending')>{{ __('ui.sessions.sv_pending') }}</option>
                <option value="done" @selected(request('status') === 'done')>{{ __('ui.sessions.sv_done') }}</option>
            </x-ui.select>
            <x-ui.select name="kind" aria-label="{{ __('ui.sessions.sv_filter_kind') }}" onchange="this.form.requestSubmit()">
                <option value="">{{ __('ui.sessions.sv_all_kinds') }}</option>
                <option value="participant" @selected(request('kind') === 'participant')>{{ __('ui.sessions.surveys_participant') }}</option>
                <option value="team" @selected(request('kind') === 'team')>{{ __('ui.sessions.surveys_team') }}</option>
            </x-ui.select>
        </x-ui.table-search>
        <div class="overflow-x-auto">
            <table class="table-ui">
                <thead><tr>
                    <th scope="col">{{ __('ui.sessions.sv_col_session') }}</th>
                    <th scope="col">{{ __('ui.sessions.sv_col_about') }}</th>
                    <th scope="col">{{ __('ui.sessions.sv_col_date') }}</th>
                    <th scope="col">{{ __('ui.sessions.sv_col_until') }}</th>
                    <th scope="col">{{ __('ui.learning.status') }}</th>
                    <th scope="col"><span class="sr-only">{{ __('ui.common.actions') }}</span></th>
                </tr></thead>
                <tbody>
                @forelse($table as $row)
                    @php
                        [$variant, $label] = $badge[$row['state']];
                        $team = $row['kind'] === 'team';
                        $end = $team ? $row['session']->manager_survey_expiry : $row['session']->survey_expiry;
                        $route = $team ? 'sessions.team_survey' : 'sessions.survey';
                    @endphp
                    <tr>
                        <td class="font-bold text-heading">{{ $row['session']->title }}</td>
                        <td class="text-sm text-muted">{{ __('ui.sessions.'.($team ? 'sv_kind_team' : 'sv_kind_mine')) }}</td>
                        <td class="whitespace-nowrap text-sm">{{ $row['session']->starts_at?->translatedFormat('j M Y') }}</td>
                        <td class="whitespace-nowrap text-sm">{{ $end?->translatedFormat('j M Y') ?? '—' }}</td>
                        <td><x-ui.badge :variant="$variant">{{ __('ui.sessions.'.$label) }}</x-ui.badge></td>
                        <td class="text-end">
                            @if($row['state'] === 'open')<x-ui.button :href="route($route, $row['session']->id)" size="sm">{{ __('ui.sessions.survey_start') }}</x-ui.button>
                            @elseif(in_array($row['state'], ['done', 'not_attended']))<x-ui.button :href="route($route, $row['session']->id)" size="sm" variant="outline">{{ __('ui.sessions.survey_view') }}</x-ui.button>@endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-muted">{{ request('sq') || request('status') || request('kind') ? __('ui.table.empty_search') : __('ui.sessions.surveys_none') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $table->links() }}
    </div>
</div>
<style>
/* search, filters and the count sit in one row; they wrap only on a narrow screen */
.sv-wrap [data-table-search]{display:flex;flex-wrap:nowrap;align-items:center;gap:.5rem}
.sv-wrap [data-table-search] input[type=search]{flex:1 1 12rem;min-width:7rem;max-width:20rem;width:auto}
.sv-wrap [data-table-search] select{flex:0 0 auto;width:auto;min-width:9rem}
.sv-wrap [data-table-search] button,.sv-wrap [data-table-search] a{flex:0 0 auto;white-space:nowrap}
.sv-wrap [data-table-search] [aria-live]{margin-inline-start:auto;white-space:nowrap}
@media (max-width:760px){.sv-wrap [data-table-search]{flex-wrap:wrap}}
</style>
