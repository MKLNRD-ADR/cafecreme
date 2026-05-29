<form method="GET" action="onlinereports.php">
    <label for="filter_type">Filter by:</label>
    <select name="filter_type" id="filter_type">
        <option value="all">All</option>
        <option value="custom">Custom</option>
    </select>

    <div id="custom_filter" style="display:none;">
        <label for="start_date">Start Date:</label>
        <input type="date" name="start_date" id="start_date">
        
        <label for="end_date">End Date:</label>
        <input type="date" name="end_date" id="end_date">
    </div>

    <button type="submit">Filter</button>
</form>

<script>
    document.getElementById("filter_type").addEventListener("change", function() {
        var filterValue = this.value;
        // Show date inputs only if 'Custom' is selected
        if (filterValue === "custom") {
            document.getElementById("custom_filter").style.display = "block";
        } else {
            document.getElementById("custom_filter").style.display = "none";
        }
    });
</script>
