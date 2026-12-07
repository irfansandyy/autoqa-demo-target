@extends('layout')
@section('main-class', 'dashboard')

@push('head')
    <link rel="stylesheet" href="{{ asset('dashboard.css') }}">
    <script src="{{ asset('dashboard.js') }}" defer></script>
@endpush

@section('content')
@php
    $tasks = [
        'welcome' => ['Write Welcome email', '12/9/2026', 'open'],
        'guide' => ['Send starter guide', '12/10/2026', 'open'],
        'invite' => ['Confirm team invites', '12/2/2026', 'complete'],
        'schedule' => ['Schedule onboarding call', '12/21/2026', 'open'],
        'review' => ['Review first-week feedback', '1/4/2027', 'open'],
    ];
@endphp

<header class="dashboard-header">
    <div>
        <h1>Account dashboard</h1>
        <p>{{ auth()->user()->email }}</p>
    </div>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit">Sign out</button>
    </form>
</header>

<div class="queue-layout" id="task-queue" data-user-id="{{ auth()->id() }}">
    <aside class="queue-progress" aria-labelledby="progress-heading">
        <h2 id="progress-heading">Sprint progress</h2>
        <p><strong id="completed-count"></strong> of {{ count($tasks) }} tasks complete</p>
        <progress id="task-progress" aria-label="Tasks completed" max="{{ count($tasks) }}"></progress>
    </aside>

    <section class="queue-panel" aria-labelledby="queue-heading">
        <h2 id="queue-heading">Onboarding queue</h2>
        <div class="queue-toolbar">
            <label for="task-search">Search tasks
                <input type="search" id="task-search">
            </label>
            <label for="task-filter">Status
                <select id="task-filter">
                    <option value="all">All tasks</option>
                    <option value="open">Open</option>
                    <option value="complete">Complete</option>
                </select>
            </label>
            <button type="button" id="sort-tasks">Sort by due date</button>
        </div>

        <table class="queue-table" aria-labelledby="queue-heading">
            <thead>
                <tr><th scope="col">Task</th><th scope="col">Due date</th><th scope="col">Status</th><th scope="col">Action</th></tr>
            </thead>
            <tbody id="task-rows">
                @foreach ($tasks as $id => [$title, $due, $status])
                    <tr data-task="{{ $id }}" data-status="{{ $status }}">
                        <th scope="row">{{ $title }}</th>
                        <td data-due-date>{{ $due }}</td>
                        <td data-status-label>{{ $status === 'complete' ? 'Complete' : 'Open' }}</td>
                        <td><button type="button">{{ $status === 'complete' ? 'Reopen' : 'Mark complete' }}</button></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p id="no-tasks" role="status" hidden>No matching tasks.</p>
    </section>
</div>
@endsection
