@extends('layouts.admin')
@section('styles')
<style>
    :root {
    --primary: #2563eb;
    --primary-dark: #1d4ed8;
    --bg: #f4f6fb;
    --card: #ffffff;
    --text: #1f2937;
    --muted: #6b7280;
    --border: #e5e7eb;
    --shadow: 0 8px 24px rgba(0,0,0,0.08);
}

/* =========================
   GLOBAL DASHBOARD STYLE
========================= */
body {
    background: var(--bg);
    color: var(--text);
}

/* =========================
   CHART GRID
========================= */
.chart-row {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(420px, 1fr));
    gap: 24px;
    margin-top: 24px;
    padding: 10px;
}

/* =========================
   CHART BOX CARD
========================= */
.chart-box {
    background: var(--card);
    border-radius: 18px;
    box-shadow: var(--shadow);
    padding: 18px;
    height: 520px;
    overflow: hidden;
    border: 1px solid var(--border);
    transition: all 0.3s ease;
}

.chart-box:hover {
    transform: translateY(-3px);
    box-shadow: 0 12px 30px rgba(0,0,0,0.12);
}

/* =========================
   CHART CENTER AREA
========================= */
.chart-container {
    display: flex;
    justify-content: center;
    align-items: center;
    height: 50vh;
    background: linear-gradient(145deg, #ffffff, #f8fafc);
    border-radius: 16px;
}

/* =========================
   DATE FILTER BAR
========================= */
.date-input-row {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 12px;
    margin: 30px 0;
    flex-wrap: wrap;
    background: var(--card);
    padding: 14px 18px;
    border-radius: 14px;
    box-shadow: var(--shadow);
}

.date-input-row label {
    font-size: 14px;
    font-weight: 600;
    color: var(--muted);
}

.date-input-row input[type="date"] {
    padding: 8px 12px;
    border-radius: 10px;
    border: 1px solid var(--border);
    background: #f9fafb;
    outline: none;
    transition: 0.2s;
}

.date-input-row input[type="date"]:focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(37,99,235,0.15);
}

/* =========================
   BUTTON STYLE
========================= */
.custom-bold-btn {
    background: var(--primary);
    color: white;
    border: none;
    padding: 9px 18px;
    font-weight: 600;
    border-radius: 10px;
    cursor: pointer;
    transition: 0.25s;
}

.custom-bold-btn:hover {
    background: var(--primary-dark);
    transform: translateY(-1px);
}

/* =========================
   LOADER (MODERN SPINNER)
========================= */
.loader {
    position: absolute;
    top: 50%;
    left: 50%;
    width: 46px;
    height: 46px;
    border-radius: 50%;
    border: 4px solid #e5e7eb;
    border-top: 4px solid var(--primary);
    animation: spin 1s linear infinite;
}

@keyframes spin {
    to { transform: rotate(360deg); }
}

/* =========================
   MOBILE OPTIMIZATION
========================= */
@media (max-width: 768px) {
    .chart-box {
        height: auto;
        min-height: 420px;
    }

    .date-input-row {
        flex-direction: column;
        align-items: stretch;
    }
}
</style>
@endsection
@section('content')

<div class="content">
    <div class="row">
        <div class="col-lg-12">
            <div class="card">

                <div class="card-body">
                    @if(session('status'))
                        <div class="alert alert-success" role="alert">
                            {{ session('status') }}
                        </div>
                    @endif
                    @can('get_sales_data')
                    <div class="my-3">
                        <div class="date-input-row">
                          <label for="start_date">Start Date:</label>
                          <input type="date" id="start_date">
                        
                          <label for="end_date">End Date:</label>
                          <input type="date" id="end_date">
                        
                          <button class="custom-bold-btn" onclick="getFilteredData()">Submit</button>
                        </div>
                    </div>
                
                        <div class="chart-container">
                            
                                <canvas id="salesChart"></canvas>
                            
                        </div>
                    @endcan
                    @can('get_order_data')
                    <div class="my-3">
                        <div class="date-input-row">
                          <label for="start_date">Start Date:</label>
                          <input type="date" id="start_date1">
                        
                          <label for="end_date">End Date:</label>
                          <input type="date" id="end_date1">
                        
                          <button class="custom-bold-btn" onclick="getOrderData()">Submit</button>
                        </div>
                        <table id="reportTable" style="width: 100%; border-collapse: collapse; font-family: Arial, sans-serif; font-size: 20px; border: 1px solid #ccc;">
                            <thead>
                                <tr style="background-color: #3498db; color: white;">
                                    <th style="padding: 16px; border: 1px solid #ccc; text-align: left;">Order Amount</th>
                                    <th style="padding: 16px; border: 1px solid #ccc; text-align: left;">Stock Amount</th>
                                    <th style="padding: 16px; border: 1px solid #ccc; text-align: left;">Req Amount</th>
                                    <th style="padding: 16px; border: 1px solid #ccc; text-align: left;">Profit</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!--<tr style="background-color: #f9f9f9;">-->
                                <!--    <td style="padding: 16px; border: 1px solid #ccc;color:red;font-weight: bold;">$12,000</td>-->
                                <!--    <td style="padding: 16px; border: 1px solid #ccc;color:red;font-weight: bold;">$8,000</td>-->
                                <!--    <td style="padding: 16px; border: 1px solid #ccc;color:red;font-weight: bold;">$4,000</td>-->
                                <!--    <td style="padding: 16px; border: 1px solid #ccc; color: green; font-weight: bold;">$2,000</td>-->
                                <!--</tr>-->
                            </tbody>
                        </table>
                    </div>
                    @endcan
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
@section('scripts')
@parent

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/luxon@3"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-adapter-luxon@1"></script>
<script>
    let chart;
    window.onload = function() {
        getOrderData();
        getFilteredData();
    };
    function getOrderData(){
        let startDate = document.getElementById('start_date1').value;
        let endDate = document.getElementById('end_date1').value;
        let tokens =0;
        if(startDate == "" || endDate == ""){
            tokens = 1;
        }
        //     const now = new Date();
        //     const targetTime = new Date();
        //     targetTime.setHours(7, 1, 0, 0);
        //     let selectedDate = new Date(now);
        //     if (now > targetTime) {
        //         selectedDate.setDate(now.getDate() + 1);
        //     }
        // const formattedDate = selectedDate.getFullYear() + '-' +
        // String(selectedDate.getMonth() + 1).padStart(2, '0') + '-' +
        // String(selectedDate.getDate()).padStart(2, '0');
        // endDate = formattedDate;
        // let pDate = new Date(formattedDate);
        // pDate.setDate(pDate.getDate() - 1);
        // startDate = pDate.getFullYear() + '-' +
        //     String(pDate.getMonth() + 1).padStart(2, '0') + '-' +
        //     String(pDate.getDate()).padStart(2, '0');
        
        // // console.log("Start Date:", startDate);
        // // console.log("End Date:", endDate);
        // }
        $.ajax({
                type: "POST",
                url: "{{ route('ajax.getOrderData') }}",  // Laravel route
                data: {
                    start_date: startDate,
                    end_date: endDate,
                    tokens: tokens,
                    _token: '{{ csrf_token() }}'  // CSRF token for security
                },
                success: function(response) {
                    console.log(response);
                    const row = `<tr style="background-color: #f9f9f9;">
                    <td style="padding: 16px; border: 1px solid #ccc;color: red; font-weight: bold;">${response.orderValue}</td>
                    <td style="padding: 16px; border: 1px solid #ccc;color: red; font-weight: bold;">${parseFloat(response.stockValue).toFixed(2)}</td>
                    <td style="padding: 16px; border: 1px solid #ccc;color: red; font-weight: bold;">${response.requistionValue}</td>
                    <td style="padding: 16px; border: 1px solid #ccc; color: green; font-weight: bold;">${response.profit}</td>
                </tr>`;
            $('#reportTable tbody').html(row);
                },
                error: function(xhr, status, error) {
                    console.error(error);
                }
            });
    }
    function getUnit(start, end) {
        const startDate = luxon.DateTime.fromISO(start);
        const endDate = luxon.DateTime.fromISO(end);
        const daysDiff = endDate.diff(startDate, 'days').days;

        if (daysDiff > 365) return 'year';
        if (daysDiff > 30) return 'month';
        return 'day';
    }

    function groupDataByUnit(data, unit) {
        const grouped = {};
    
        data.forEach(item => {
            const dt = luxon.DateTime.fromISO(item.date);
            let key;
    
            if (unit === 'day') {
                key = dt.toISODate(); // 'YYYY-MM-DD'
            } else if (unit === 'month') {
                key = dt.toFormat('yyyy-MM'); // 'YYYY-MM'
            } else if (unit === 'year') {
                key = dt.toFormat('yyyy'); // 'YYYY'
            }
    
            if (!grouped[key]) {
                grouped[key] = { sales_amount: 0,order_amount: 0,short_amount:0.00 }; // Initialize both fields
            }
            grouped[key].sales_amount += item.sales_amount;
            grouped[key].order_amount += item.order_amount;
            grouped[key].short_amount += item.short_amount;
        });
    
        return Object.entries(grouped).map(([date, total]) => {
            let isoDate;
            if (unit === 'month') {
                isoDate = `${date}-01`; // 'YYYY-MM-01'
            } else if (unit === 'year') {
                isoDate = `${date}-01-01`; // 'YYYY-01-01'
            } else {
                isoDate = date;
            }
    
            return {
                date: isoDate,
                sales_amount: total.sales_amount,
                order_amount: total.order_amount,
                short_amount: total.short_amount
            };
        });
    }

    function renderChart(data, unit) {
        const ctx = document.getElementById('salesChart').getContext('2d');
        if (chart) chart.destroy();

        const start = data[0].date;
        const end = data[data.length - 1].date;
        const processedData = groupDataByUnit(data, unit);
        

        chart = new Chart(ctx, {
            type: 'line',
            data: {
                datasets: [
                    {
                        label: 'Sales',
                        data: processedData.map(d => ({
                            x: d.date,
                            y: d.sales_amount
                        })),
                        borderColor: 'green',
                        backgroundColor: 'rgba(0, 0, 255, 0.1)',
                        tension: 0.3,
                        borderWidth: 3,
                        pointRadius: 4,
                        pointHoverRadius: 6,
                        pointBackgroundColor: 'white',
                        pointBorderColor: 'currentColor'
                    },
                    {
                        label: 'Order Amount',
                        data: processedData.map(d => ({
                            x: d.date,
                            y: d.order_amount
                        })),
                        borderColor: 'red',
                        backgroundColor: 'rgba(255, 0, 0, 0.1)',
                        tension: 0.3,
                        borderWidth: 3,
                        pointRadius: 4,
                        pointHoverRadius: 6,
                        pointBackgroundColor: 'white',
                        pointBorderColor: 'currentColor'
                    },
                    {
                        label: 'Short Amount',
                        data: processedData.map(d => ({
                            x: d.date,
                            y: d.short_amount
                        })),
                        borderColor: 'blue',
                        backgroundColor: 'rgba(0, 0, 255, 0.1)',
                        tension: 0.3,
                        borderWidth: 3,
                        pointRadius: 4,
                        pointHoverRadius: 6,
                        pointBackgroundColor: 'white',
                        pointBorderColor: 'currentColor'
                    }
                ]
            },
            options: {
                    responsive: true,
                    interaction: {
                        mode: 'index',
                        intersect: false
                    },
                plugins: {
                    loading: {
                        backgroundColor: '#fff',
                        spinnerColor: '#3498db',  // Blue spinner color
                        text: 'Loading Data...',  // Optional loading text
                     },
                     title: {
                      display: true,
                      text: 'SALES GRAPH',
                      font: {
                        size: 20,
                        weight: 'bold'
                      },
                      color: '#333',
                      padding: {
                        top: 10,
                        bottom: 20
                      }
                    },
                    legend: {
                        display: true,
                        onClick: Chart.defaults.plugins.legend.onClick // restore default behavior
                    },
                    tooltip: {
                        callbacks: {
                            // label: context => `${context.dataset.label}: $${context.parsed.y}`
                            label: context => {
                                const rawValue = context.raw?.y ?? context.parsed.y;
                                const formatted = rawValue.toLocaleString(undefined, {
                                    minimumFractionDigits: 2,
                                    maximumFractionDigits: 2
                                });
                                return `${context.dataset.label}: TK.${formatted}`;
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        title: {
                            display: true,
                            text: 'Date',
                            font: {
                              weight: 'bold',
                              size: 14
                            },
                            color: '#000'
                        },
                        ticks: {
                            font: {
                              weight: 'bold',
                              size: 14
                            },
                            color: '#000'
                         },
                        type: 'time',
                        time: {
                            unit: unit,
                            stepSize: unit === 'year' ? 1 : undefined, // 👈 Force one tick per year
                            tooltipFormat: unit === 'year' ? 'yyyy' : 'MMM dd, yyyy',
                            displayFormats: {
                                day: 'MMM dd yyyy',
                                month: 'MMM yyyy',
                                year: 'yyyy'
                            }
                        }
                    },
                    y: {
                        beginAtZero: false,
                        title: {
                            display: true,
                            text: 'Amount ( BDT.)',
                            font: {
                              weight: 'bold',
                              size: 14
                            },
                            color: '#000'
                         },
                        ticks: {
                            font: {
                              weight: 'bold',
                              size: 14
                            },
                            color: '#000',
                            callback: value => {
                            if (value >= 1_000_000_000) {
                                return 'TK.' + (value / 1_000_000_000).toFixed(1) + 'B';
                            } else if (value >= 1_000_000) {
                                return 'TK.' + (value / 1_000_000).toFixed(1) + 'M';
                            } else if (value >= 1_000) {
                                return 'TK.' + (value / 1_000).toFixed(1) + 'K';
                            }
                            return 'TK.' + value;
                        }
                        }
                    }
                }
            }
        });
    }
    function getFilteredData() {
            const startDate = document.getElementById('start_date').value;
            const endDate = document.getElementById('end_date').value;
            let tokens = 0;
            if(startDate == "" || endDate == ""){
                tokens = 1;
            } 
            // console.log(startDate);
            // console.log(endDate);
            let filteredData1 = [];
            // Perform an AJAX request using jQuery's $.ajax
            $.ajax({
                type: "POST",
                url: "{{ route('ajax.salesData') }}",  // Laravel route
                data: {
                    start_date: startDate,
                    end_date: endDate,
                    tokens: tokens,
                    _token: '{{ csrf_token() }}'  // CSRF token for security
                },
                success: function(response) {
                    // Handle the response and render the chart
                    filteredData1 = response;
                    // console.log(filteredData1.length);
                    console.log(filteredData1);
                    if (filteredData1.length > 0) {
                        const startDate = luxon.DateTime.fromISO(filteredData1[0].date);
                        const endDate = luxon.DateTime.fromISO(filteredData1[filteredData1.length - 1].date);
                        const daysDiff = endDate.diff(startDate, 'days').days;
                        // console.log(filteredData1.length);
                        // console.log(daysDiff);
                        let unit = 'day';
                        if (daysDiff > 365) unit = 'year';
                        else if (daysDiff > 30) unit = 'month';
                        // console.log(unit);
                        renderChart(filteredData1, unit); // ✅ pass filtered data and unit
                    }
                },
                error: function(xhr, status, error) {
                    console.error(error);
                }
            });
        }

    // Initial render
    // const groupedDayData = groupDataByUnit(rawData, 'day');
    // renderChart(groupedDayData, 'day');
</script>

@endsection