<?php
include "config.php";

echo "<h2>Trading Report</h2>";

echo "<table border='1' cellpadding='5'>";
echo "<tr>
<th>Pair</th>
<th>Type</th>
<th>Entry</th>
<th>SL</th>
<th>Exit</th>
<th>Lot</th>
<th>Pips</th>
<th>Profit</th>
</tr>";

$result = mysqli_query($conn, "SELECT * FROM trades");

while($row = mysqli_fetch_assoc($result)){
    echo "<tr>";
    echo "<td>".$row['pair_name']."</td>";
    echo "<td>".$row['type']."</td>";
    echo "<td>".$row['entry_price']."</td>";
    echo "<td>".$row['stop_loss']."</td>";
    echo "<td>".$row['exit_price']."</td>";
    echo "<td>".$row['lot_size']."</td>";
    echo "<td>".$row['pips']."</td>";
    echo "<td>".$row['profit']."</td>";
    echo "</tr>";
}

echo "</table>";
?>

<script>
window.print();
</script>