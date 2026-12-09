<h2>Calls Counter Summary</h2>

<table border="1" width="100%" cellpadding="5">
    <thead>
        <tr>
            <th>User Name</th>
            <th>No. of Dials</th>
            <th>Answered Calls</th>
            <th>Call Duration</th>
            <th>Month</th>
            <th>Closers</th>
            <th>Conversion %</th>
        </tr>
    </thead>
    <tbody>
        @foreach($data as $row)
        <tr>
            <td>{{ $row['User Name'] }}</td>
            <td>{{ $row['No. of Dials'] }}</td>
            <td>{{ $row['Answered Calls'] }}</td>
            <td>{{ $row['Call Duration'] }}</td>
            <td>{{ $row['Month'] }}</td>
            <td>{{ $row['Closers'] }}</td>
            <td>{{ $row['Conversion %'] }}</td>
        </tr>
        @endforeach
    </tbody>
</table>