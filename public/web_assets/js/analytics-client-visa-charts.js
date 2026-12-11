(function (window) {
    'use strict';

    var OPTIONAL_CLIENT_VISA_FILTERS = {
        // "always" charts are listed by the page itself (in their place in the list), not by availability.
        web: [
            { key: 'by_application_type', always: true, text: 'By Application Type', value: 'ByClientsPerApplicationType', apiType: 'byClientsPerApplicationType', labelField: 'application_name' },
            { key: 'by_university', text: 'By University', value: 'ByClientUniversity', apiType: 'byClientUniversity', labelField: 'institution' },
            { key: 'by_course', text: 'By Course', value: 'ByClientCourse', apiType: 'byClientCourse', labelField: 'course_name' },
            { key: 'by_course_duration', text: 'By Course Duration', value: 'ByClientCourseDuration', apiType: 'byClientCourseDuration', labelField: 'course_duration' },
            { key: 'by_intake', text: 'By Course Intake', value: 'ByClientIntake', apiType: 'byClientIntake', labelField: 'intake' },
            { key: 'by_employer', text: 'By Employer', value: 'ByClientEmployer', apiType: 'byClientEmployer', labelField: 'employer_name' },
            { key: 'by_job_role', text: 'By Job Role', value: 'ByClientJobRole', apiType: 'byClientJobRole', labelField: 'employment_role' },
        ],
        admin: [
            { key: 'by_application_type', always: true, text: 'By Application Type', value: 'By Client Application Type', apiType: 'byClientsPerApplicationType', labelField: 'application_name' },
            { key: 'by_university', text: 'By University', value: 'By Client University', apiType: 'byClientUniversity', labelField: 'institution' },
            { key: 'by_course', text: 'By Course', value: 'By Client Course', apiType: 'byClientCourse', labelField: 'course_name' },
            { key: 'by_course_duration', text: 'By Course Duration', value: 'By Client Course Duration', apiType: 'byClientCourseDuration', labelField: 'course_duration' },
            { key: 'by_intake', text: 'By Course Intake', value: 'By Client Intake', apiType: 'byClientIntake', labelField: 'intake' },
            { key: 'by_employer', text: 'By Employer', value: 'By Client Employer', apiType: 'byClientEmployer', labelField: 'employer_name' },
            { key: 'by_job_role', text: 'By Job Role', value: 'By Client Job Role', apiType: 'byClientJobRole', labelField: 'employment_role' },
        ],
    };

    window.clientVisaChartFilters = window.clientVisaChartFilters || {
        by_university: false,
        by_course: false,
        by_course_duration: false,
        by_intake: false,
        by_employer: false,
        by_job_role: false,
    };

    window.clientVisaChartFilterDefinitions = OPTIONAL_CLIENT_VISA_FILTERS;

    window.appendAvailableClientVisaFilters = function (langArray, mode) {
        var definitions = OPTIONAL_CLIENT_VISA_FILTERS[mode] || OPTIONAL_CLIENT_VISA_FILTERS.web;
        var availability = window.clientVisaChartFilters || {};

        definitions.forEach(function (definition) {
            if (!definition.always && availability[definition.key]) {
                langArray.push({
                    text: definition.text,
                    value: definition.value,
                });
            }
        });
    };

    window.fetchClientVisaChartFilters = function (subId, reportUrl) {
        if (!subId) {
            window.clientVisaChartFilters = {
                by_university: false,
                by_course: false,
                by_course_duration: false,
                by_intake: false,
                by_employer: false,
                by_job_role: false,
            };
            return $.Deferred().resolve(window.clientVisaChartFilters).promise();
        }

        return $.ajax({
            type: 'GET',
            url: reportUrl,
            data: {
                type: 'clientVisaChartFilterAvailability',
                subid: subId,
            },
        }).then(function (response) {
            window.clientVisaChartFilters = response.data || {};
            return window.clientVisaChartFilters;
        }).catch(function () {
            window.clientVisaChartFilters = {
                by_university: false,
                by_course: false,
                by_course_duration: false,
                by_intake: false,
                by_employer: false,
                by_job_role: false,
            };
            return window.clientVisaChartFilters;
        });
    };

    window.findClientVisaChartDefinition = function (selectedFilter, mode) {
        var definitions = OPTIONAL_CLIENT_VISA_FILTERS[mode] || OPTIONAL_CLIENT_VISA_FILTERS.web;
        return definitions.find(function (definition) {
            return definition.value === selectedFilter;
        }) || null;
    };

    // "Download Chart" saves the chart on screen as an A4 PDF. onclick (not addEventListener), so
    // running the chart again doesn't add a second handler.
    function attachChartPdfDownload(title) {
        var button = document.getElementById('downloadPdf');
        if (!button || !window.html2canvas || !window.jspdf) {
            return;
        }

        button.onclick = function (event) {
            event.preventDefault();
            if (button.getAttribute('data-downloading') === 'true') {
                return;
            }
            button.setAttribute('data-downloading', 'true');
            button.disabled = true;

            window.html2canvas(document.getElementById('myChart')).then(function (canvas) {
                var pdfWidth = 595;
                var pdfHeight = 842;
                var pdf = new window.jspdf.jsPDF({ orientation: 'portrait', unit: 'px', format: [pdfWidth, pdfHeight] });
                var scale = Math.min(pdfWidth / canvas.width, pdfHeight / canvas.height);
                var imgWidth = canvas.width * scale;
                var imgHeight = canvas.height * scale;

                pdf.addImage(canvas.toDataURL('image/png'), 'PNG', (pdfWidth - imgWidth) / 2, 20, imgWidth, imgHeight);
                pdf.save(title + '.pdf');
            }).catch(function (error) {
                console.error('Error generating PDF: ', error);
            }).finally(function () {
                setTimeout(function () {
                    button.removeAttribute('data-downloading');
                    button.disabled = false;
                }, 1000);
            });
        };
    }

    window.renderClientVisaDetailChart = function (options) {
        var chartStatus = Chart.getChart('myChart');
        if (chartStatus !== undefined) {
            chartStatus.destroy();
        }

        $.ajax({
            type: 'GET',
            url: options.reportUrl,
            data: {
                type: options.apiType,
                subid: options.subId,
                country: options.country,
                startDate: options.startDate,
                endDate: options.endDate,
            },
            success: function (data) {
                if (options.checkIfDataIsEmpty(data, options.title)) {
                    return;
                }

                $('#downloadPdf').prop('disabled', false).show();

                // Rows arrive in display order from the server (numeric categories low to high).
                var result = Array.isArray(data.data) ? data.data : [];
                var labels = [];
                var numbers = [];

                result.forEach(function (row) {
                    var label = String(row[options.labelField] || '').trim();
                    var count = Number(row.total_clients || 0);
                    if (label && count > 0) {
                        labels.push(label);
                        numbers.push(count);
                    }
                });

                var ctx = document.getElementById('myChart');
                var dynamicColors = options.generateDistinctColors(labels.length);

                new Chart(ctx, {
                    type: options.chartType,
                    data: {
                        labels: labels,
                        datasets: [{
                            label: '',
                            data: numbers,
                            borderWidth: 2,
                            borderColor: 'black',
                            backgroundColor: dynamicColors,
                        }],
                    },
                    options: {
                        maintainAspectRatio: false,
                        responsive: true,
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    stepSize: 1,
                                    precision: 0,
                                },
                            },
                        },
                        plugins: {
                            title: {
                                display: true,
                                text: options.title,
                                font: {
                                    size: 20,
                                    weight: 800,
                                },
                                padding: {
                                    bottom: 30,
                                },
                                color: 'black',
                                align: 'center',
                            },
                            legend: {
                                display: true,
                                position: 'bottom',
                                labels: {
                                    padding: 12,
                                },
                            },
                            tooltip: options.buildTooltipOptions ? options.buildTooltipOptions() : {},
                        },
                    },
                });

                attachChartPdfDownload(options.title);

                if (typeof options.onComplete === 'function') {
                    options.onComplete();
                }
            },
        });
    };
})(window);
