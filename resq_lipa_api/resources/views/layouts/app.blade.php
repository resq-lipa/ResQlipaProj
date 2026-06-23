<!DOCTYPE html>
<html>
<head>
    <title>ResQ-Lipa</title>
</head>
<body>

<div>
    <h3>
        Admin |
        Administrator |
        {{ now() }}
    </h3>
</div>

<hr>

<div style="display:flex">

    <div style="width:250px">

        <ul>
            <li><a href="/dashboard">Dashboard</a></li>
            <li><a href="/users">Users</a></li>
            <li><a href="/verification">Verification</a></li>
            <li><a href="/incidents">Incidents</a></li>
            <li><a href="/analytics">Analytics</a></li>
            <li><a href="/">Logout</a></li>
        </ul>

    </div>

    <div style="margin-left:20px">

        @yield('content')

    </div>

</div>

</body>
</html>