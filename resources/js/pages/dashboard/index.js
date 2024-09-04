import ApexCharts from 'apexcharts/dist/apexcharts.min.js';

$(document).ready(() => {

    function fetchUploadSuccessHistory() {
        $.ajax({
            url: '/upload/success-history',
            method: 'GET',
            success: function (response) {
                createUploadHistoryChart('upload', response.categories, response.series);
            },
            error: function (error) {
                console.error('Error fetching upload success history:', error);
            }
        });
    }

    function fetchDeviceAllocationData() {
        $.ajax({
            url: '/devices/group/read',
            method: 'GET',
            success: function (response) {
                createDeviceAllocationChart('device-allocation', response);
            },
            error: function (error) {
                console.error('Error fetching device allocation data:', error);
            }
        });
    }

    function createUploadHistoryChart(elementId, categories, seriesData) {
        var colors = ["#3e60d5"];
        var dataColors = $(`#${elementId}`).data('colors');
        if (dataColors) {
            colors = dataColors.split(",");
        }

        var options = {
            chart: {
                height: 380,
                type: 'bar',
                toolbar: {
                    show: true, // Enable toolbar
                    tools: {
                        download: true, // Enable download button
                        selection: false,
                        zoom: false,
                        zoomin: false,
                        zoomout: false,
                        pan: false,
                        reset: false,
                        customIcons: []
                    },
                    export: {
                        csv: {
                            filename: 'upload_success_data',
                            columnDelimiter: ',',
                            headerCategory: 'Date',
                            headerValue: 'Success Count'
                        },
                        svg: {
                            filename: 'upload_success_chart'
                        },
                        png: {
                            filename: 'upload_success_chart'
                        }
                    }
                }
            },
            plotOptions: {
                bar: {
                    borderRadius: 10,
                    dataLabels: {
                        position: 'top', // top, center, bottom
                    },
                }
            },
            dataLabels: {
                enabled: false // Disable data labels on top of the bars
            },
            colors: colors,
            legend: {
                show: true,
                horizontalAlign: "center",
                offsetX: 0,
                offsetY: -5,
            },
            series: [{
                name: seriesData.name,
                data: seriesData.data
            }],
            xaxis: {
                categories: categories,
                labels: {
                    show: false, // Hide x-axis labels (dates)
                },
                axisBorder: {
                    show: false
                },
                axisTicks: {
                    show: false
                },
            },
            tooltip: {
                enabled: true,
                x: {
                    show: true,
                    formatter: function (val) {
                        return val; // Show the date (category) in the tooltip
                    }
                },
                y: {
                    formatter: function (val) {
                        return val; // Show only the value in the tooltip
                    }
                },
                marker: {
                    show: false // Hide the series marker since we're not showing the series name again
                }
            },
            fill: {
                gradient: {
                    enabled: false,
                    shade: 'light',
                    type: "horizontal",
                    shadeIntensity: 0.25,
                    gradientToColors: undefined,
                    inverseColors: true,
                    opacityFrom: 1,
                    opacityTo: 1,
                    stops: [50, 0, 100, 100]
                },
            },
            yaxis: {
                axisBorder: {
                    show: false
                },
                axisTicks: {
                    show: false,
                },
                labels: {
                    show: true,
                    formatter: function (val) {
                        return Math.round(val);
                    },
                    style: {
                        fontSize: '12px',
                        colors: ["#304758"]
                    }
                }
            },
            grid: {
                row: {
                    colors: ['transparent', 'transparent'],
                    opacity: 0.2
                },
                borderColor: '#f1f3fa'
            }
        }

        var chart = new ApexCharts(
            document.querySelector(`#${elementId}`),
            options
        );

        chart.render();
    }
    function createDeviceAllocationChart(elementId, data) {
        // Group data by type and then by brand, summing the total devices for each brand within each type
        const typeGroupedData = data.reduce((acc, item) => {
            if (!acc[item.type]) {
                acc[item.type] = {};
            }
            if (!acc[item.type][item.brand]) {
                acc[item.type][item.brand] = 0;
            }
            acc[item.type][item.brand] += item.total_devices;
            return acc;
        }, {});

        // Prepare data for the radar chart
        const types = Object.keys(typeGroupedData);
        const brands = [...new Set(data.map(item => item.brand))]; // Get unique brands across all types

        const seriesData = types.map(type => {
            const seriesValues = brands.map(brand => typeGroupedData[type][brand] || 0);
            return {
                name: type,
                data: seriesValues
            };
        });

        var colors = ['#47ad77', '#3e60d5', '#FF4560', '#00E396']; // Adjust colors as needed
        var dataColors = $(`#${elementId}`).data('colors');
        if (dataColors) {
            colors = dataColors.split(",");
        }

        var options = {
            chart: {
                height: 380,
                type: 'radar', // Radar chart type
                toolbar: {
                    show: true,
                    tools: {
                        download: false // Disable the download option
                    }
                }
            },
            series: seriesData, // Series data grouped by type
            labels: brands, // Brand names as labels
            colors: colors,
            stroke: {
                width: 2, // Adjust stroke width for better visibility
                colors: colors
            },
            markers: {
                size: 4, // Adjust marker size
                colors: colors, // Color of the points
                strokeWidth: 2,
                hover: {
                    size: 6 // Increase size when hovering over points
                }
            },
            dataLabels: {
                enabled: true, // Enable data labels
                formatter: function (val) {
                    return val; // Display the values directly
                },
                style: {
                    fontSize: '12px',
                    colors: colors // Set the label color to match the line color
                }
            },
            xaxis: {
                categories: brands, // Brand names on the x-axis
                labels: {
                    show: true // Show x-axis labels
                }
            },
            yaxis: {
                show: true, // Show y-axis
                labels: {
                    formatter: function (val) {
                        return Math.round(val); // Round the values for display
                    }
                }
            },
            fill: {
                opacity: 0.2, // Slightly transparent fill for a softer look
                colors: colors
            },
            grid: {
                show: true, // Show grid
                borderColor: '#f1f3fa'
            },
            legend: {
                show: true,
                position: 'top',
                horizontalAlign: 'center',
                offsetY: 0,
                labels: {
                    useSeriesColors: true,
                }
            }
        };

        var chart = new ApexCharts(
            document.querySelector(`#${elementId}`),
            options
        );

        chart.render();
    }



    function init() {
        fetchUploadSuccessHistory();
        fetchDeviceAllocationData();
    }

    init();
});
