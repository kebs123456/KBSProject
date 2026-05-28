<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
    <style>
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            color: #172033;
            font-size: 12px;
        }

        h1 {
            margin: 0 0 4px;
            font-size: 24px;
        }

        h2 {
            margin: 22px 0 8px;
            font-size: 16px;
        }

        .meta {
            margin-bottom: 18px;
            color: #52657d;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }

        th,
        td {
            border: 1px solid #cbd5e1;
            padding: 8px;
            text-align: left;
            vertical-align: top;
        }

        th {
            background: #123d32;
            color: #ffffff;
        }

        .metric-table td:first-child {
            width: 220px;
            font-weight: bold;
        }

        .empty {
            color: #64748b;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <h1>{{ $title }}</h1>
    <div class="meta">
        Role: {{ $role }}<br>
        Generated: {{ $generatedAt->format('F d, Y h:i A') }}
    </div>

    <h2>Summary</h2>
    <table class="metric-table">
        <tbody>
            @foreach($metrics as $metric)
                <tr>
                    <td>{{ $metric['label'] }}</td>
                    <td>{{ $metric['value'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @isset($studentProfile)
        <h2>Student Profile</h2>
        @if($studentProfile)
            <table>
                <tbody>
                    <tr><th>Student ID</th><td>{{ $studentProfile->student_id }}</td></tr>
                    <tr><th>Name</th><td>{{ $studentProfile->first_name }} {{ $studentProfile->last_name }}</td></tr>
                    <tr><th>Email</th><td>{{ $studentProfile->email }}</td></tr>
                    <tr><th>Contact Number</th><td>{{ $studentProfile->contact_number }}</td></tr>
                    <tr><th>Address</th><td>{{ $studentProfile->address }}</td></tr>
                    <tr><th>Degree</th><td>{{ $studentProfile->degree->degree_title ?? 'No Degree' }}</td></tr>
                    <tr><th>Account Username</th><td>{{ $studentProfile->userAccount->username ?? 'No Account' }}</td></tr>
                </tbody>
            </table>
        @else
            <p class="empty">No student profile is linked to this account yet.</p>
        @endif
    @endisset

    @if($students->isNotEmpty())
        <h2>Student Records</h2>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Account</th>
                    <th>Student ID</th>
                    <th>Name</th>
                    <th>Degree</th>
                    <th>Email</th>
                    <th>Contact</th>
                    <th>Address</th>
                </tr>
            </thead>
            <tbody>
                @foreach($students as $student)
                    <tr>
                        <td>{{ $student->id }}</td>
                        <td>{{ $student->userAccount->username ?? 'No Account' }}</td>
                        <td>{{ $student->student_id }}</td>
                        <td>{{ $student->first_name }} {{ $student->last_name }}</td>
                        <td>{{ $student->degree->degree_title ?? 'No Degree' }}</td>
                        <td>{{ $student->email }}</td>
                        <td>{{ $student->contact_number }}</td>
                        <td>{{ $student->address }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if($teachers->isNotEmpty())
        <h2>Teacher Accounts</h2>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Status</th>
                    <th>Created</th>
                </tr>
            </thead>
            <tbody>
                @foreach($teachers as $teacher)
                    <tr>
                        <td>{{ $teacher->id }}</td>
                        <td>{{ $teacher->username }}</td>
                        <td>{{ $teacher->email }}</td>
                        <td>{{ $teacher->is_active ? 'Active' : 'Inactive' }}</td>
                        <td>{{ optional($teacher->created_at)->format('Y-m-d') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</body>
</html>
