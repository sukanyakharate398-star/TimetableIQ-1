(() => {
    const records = [];
    const departmentSelect = document.getElementById("department-filter");
    const semesterSelect = document.getElementById("semester-filter");
    const yearSelect = document.getElementById("year-filter");
    const divisionSelect = document.getElementById("division-filter");
    const message = document.getElementById("student-message");
    const container = document.getElementById("approved-timetables");
    const departmentCards = [...document.querySelectorAll(".department-card")];

    function setOptions(select, placeholder, values) {
        const previous = select.value;
        const options = [...new Set(values.filter(Boolean))].sort();
        select.replaceChildren(new Option(placeholder, ""));
        options.forEach(value => select.add(new Option(value, value)));
        select.disabled = options.length === 0;
        select.value = options.includes(previous) ? previous : "";
    }

    function matchesSelection(record) {
        return record.department === departmentSelect.value &&
            record.semester === semesterSelect.value &&
            (!yearSelect.value || record.academicYear === yearSelect.value) &&
            (!divisionSelect.value || (record.divisions || []).includes(divisionSelect.value));
    }

    function latestTimetables(matchingRecords) {
        const latestBySelection = new Map();
        matchingRecords.forEach(record => {
            const key = [record.department, record.semester, record.academicYear].join("|");
            const approvedAt = Date.parse(record.approvedAt || "") || 0;
            const previous = latestBySelection.get(key);
            if (!previous || approvedAt >= previous.approvedAt) {
                latestBySelection.set(key, { record, approvedAt });
            }
        });
        return [...latestBySelection.values()].map(item => item.record);
    }

    function updateSemesters() {
        const department = departmentSelect.value;
        const semesters = department === "BASIC SCIENCE" ? [1, 2] : department ? [3, 4, 5, 6, 7, 8] : [];
        semesterSelect.replaceChildren(new Option(
            department ? "Select Semester" : "Select Department First",
            ""
        ));
        semesters.forEach(number => semesterSelect.add(new Option("Semester " + number, "Semester " + number)));
        semesterSelect.disabled = semesters.length === 0;
        yearSelect.replaceChildren(new Option("All Academic Years", ""));
        yearSelect.disabled = true;
        divisionSelect.replaceChildren(new Option("All Divisions", ""));
        divisionSelect.disabled = true;
        render();
    }

    function updateDependentFilters() {
        const semester = semesterSelect.value;
        const currentRecords = records.filter(record =>
            record.department === departmentSelect.value &&
            (!semester || record.semester === semester)
        );
        setOptions(yearSelect, "All Academic Years", currentRecords.map(record => record.academicYear));

        const yearRecords = currentRecords.filter(record =>
            !yearSelect.value || record.academicYear === yearSelect.value
        );
        setOptions(divisionSelect, "All Divisions", yearRecords.flatMap(record => record.divisions || []));
        render();
    }

    function createTable(headers, rows, className) {
        const table = document.createElement("table");
        table.className = className;
        const head = document.createElement("thead");
        const headingRow = document.createElement("tr");
        headers.forEach(text => {
            const cell = document.createElement("th");
            cell.textContent = text;
            headingRow.appendChild(cell);
        });
        head.appendChild(headingRow);
        table.appendChild(head);
        const body = document.createElement("tbody");
        rows.forEach(values => {
            const row = document.createElement("tr");
            values.forEach(text => {
                const cell = document.createElement("td");
                cell.textContent = text;
                row.appendChild(cell);
            });
            body.appendChild(row);
        });
        table.appendChild(body);
        return table;
    }

    function renderGrid(containerNode, record, grid) {
        const wrapper = document.createElement("div");
        wrapper.className = "table-scroll";
        const table = document.createElement("table");
        table.className = "weekly-grid";
        const head = document.createElement("thead");
        const heading = document.createElement("tr");
        const dayHeader = document.createElement("th");
        dayHeader.textContent = "Day";
        heading.appendChild(dayHeader);
        record.columns.forEach(column => {
            const cell = document.createElement("th");
            const label = document.createElement("span");
            label.textContent = column.label;
            const time = document.createElement("small");
            time.textContent = column.time;
            cell.append(label, time);
            heading.appendChild(cell);
        });
        head.appendChild(heading);
        table.appendChild(head);

        const body = document.createElement("tbody");
        record.days.forEach(day => {
            const row = document.createElement("tr");
            const dayCell = document.createElement("th");
            dayCell.className = "day-cell";
            dayCell.textContent = day;
            row.appendChild(dayCell);
            for (let columnPosition = 0; columnPosition < record.columns.length; columnPosition++) {
                const column = record.columns[columnPosition];
                const cell = document.createElement("td");
                const value = grid[day][column.index];
                if (column.kind !== "teaching") {
                    cell.className = "break-cell";
                    cell.textContent = column.label;
                } else if (!value) {
                    cell.textContent = "-";
                } else {
                    if (value.durationHours === 2) {
                        cell.classList.add("practical-cell");
                        const nextColumn = record.columns[columnPosition + 1];
                        if (nextColumn && nextColumn.kind === "teaching" &&
                            grid[day][nextColumn.index] &&
                            grid[day][nextColumn.index].sessionId === value.sessionId) {
                            cell.colSpan = 2;
                            columnPosition++;
                        }
                    }
                    const subject = document.createElement("span");
                    subject.textContent = value.subjectName + " (" + value.subjectCode + ")";
                    const faculty = document.createElement("small");
                    faculty.textContent = value.faculty;
                    cell.append(subject, faculty);
                    if (value.laboratory) {
                        const allocation = document.createElement("small");
                        allocation.textContent = value.laboratory;
                        cell.appendChild(allocation);
                    }
                    if (value.durationHours === 2 && column.index > 0 &&
                        grid[day][column.index - 1] &&
                        grid[day][column.index - 1].sessionId === value.sessionId) {
                        const continuation = document.createElement("small");
                        continuation.textContent = "Continued practical";
                        cell.appendChild(continuation);
                    }
                }
                row.appendChild(cell);
            }
            body.appendChild(row);
        });
        table.appendChild(body);
        wrapper.appendChild(table);
        containerNode.appendChild(wrapper);
    }

    function getDivisionGrid(record, division) {
        const currentGrid = record.timetableByDivision?.[division.name];
        if (currentGrid) return currentGrid;

        // Older approved records saved one grid per batch; show the first grid for that division.
        const legacyGrids = record.timetableByClass || {};
        const firstBatchGrid = legacyGrids[division.name + " / Batch 1"];
        if (firstBatchGrid) return firstBatchGrid;
        const legacyKey = Object.keys(legacyGrids).find(key => key.startsWith(division.name + " / "));
        return legacyKey ? legacyGrids[legacyKey] : null;
    }

    function getDivisionBatches(record, divisionIndex) {
        const batches = record.batches || [];
        const hasDivisionAssignments = batches.some(batch =>
            Object.prototype.hasOwnProperty.call(batch, "divisionIndex")
        );
        return hasDivisionAssignments
            ? batches.filter(batch => Number(batch.divisionIndex) === divisionIndex)
            : batches;
    }

    function getBatchName(batch, index) {
        const name = String(batch.batchName || batch.name || "").trim();
        return name && !/^(Division|Batch)\s+\d+$/i.test(name) ? name : "Batch " + (index + 1);
    }

    function renderRecord(record) {
        const card = document.createElement("article");
        card.className = "approved-card";
        const title = document.createElement("h2");
        title.textContent = record.department + " | " + record.semester + " | " + record.academicYear;
        card.appendChild(title);
        if (record.id) {
            const exports = document.createElement("nav");
            exports.className = "export-actions";
            exports.setAttribute("aria-label", "Download approved timetable");
            [
                ["pdf", "Download PDF"],
                ["xlsx", "Download Excel"],
                ["csv", "Download CSV"]
            ].forEach(([format, label]) => {
                const link = document.createElement("a");
                link.href = "api/export.php?id=" + encodeURIComponent(record.id) +
                    "&format=" + encodeURIComponent(format);
                link.textContent = label;
                link.setAttribute("download", "");
                exports.appendChild(link);
            });
            card.appendChild(exports);
        }

        card.appendChild(document.createElement("h3")).textContent = "Timetable";
        const divisions = record.divisionDetails ||
            (record.divisions || []).map(name => ({ name, classroom: "" }));
        const visibleDivisions = divisions.filter(division =>
            !divisionSelect.value || divisionSelect.value === division.name
        );
        visibleDivisions.forEach(division => {
            const divisionHeading = document.createElement("h4");
            divisionHeading.textContent = division.name + (division.classroom ? " | Classroom " + division.classroom : "");
            card.appendChild(divisionHeading);
            const grid = getDivisionGrid(record, division);
            if (grid) renderGrid(card, record, grid);
        });

        card.appendChild(document.createElement("h3")).textContent = "Subject and Faculty Details";
        card.appendChild(createTable(
            ["Subject Code", "Subject Name", "Faculty Name"],
            (record.subjects || []).map(subject => [subject.code, subject.name, subject.faculty]),
            "detail-table"
        ));

        card.appendChild(document.createElement("h3")).textContent = "Batch Details";
        const batchRows = [];
        visibleDivisions.forEach(division => {
            const divisionIndex = divisions.findIndex(item => item.name === division.name);
            getDivisionBatches(record, divisionIndex).forEach((batch, index) => {
                batchRows.push([
                    division.name,
                    getBatchName(batch, index),
                    batch.startingUsn || "",
                    batch.endingUsn || ""
                ]);
            });
        });
        card.appendChild(createTable(
            ["Division", "Batch Name", "Starting USN", "Ending USN"],
            batchRows,
            "detail-table"
        ));
        container.appendChild(card);
    }

    function render() {
        container.replaceChildren();
        if (!departmentSelect.value) {
            message.textContent = "Select a department to continue.";
            message.classList.remove("error");
            return;
        }
        if (!semesterSelect.value) {
            message.textContent = "Select a semester to view approved timetables.";
            message.classList.remove("error");
            return;
        }
        const filtered = latestTimetables(records.filter(matchesSelection));
        if (!filtered.length) {
            message.textContent = "Timetable Not Yet Published.";
            message.classList.add("error");
            return;
        }
        message.textContent = "";
        message.classList.remove("error");
        filtered.forEach(renderRecord);
    }

    departmentSelect.addEventListener("change", () => {
        departmentCards.forEach(card => card.classList.toggle(
            "active",
            card.dataset.department === departmentSelect.value
        ));
        updateSemesters();
    });
    departmentCards.forEach(card => card.addEventListener("click", () => {
        departmentSelect.value = card.dataset.department;
        departmentSelect.dispatchEvent(new Event("change"));
    }));
    semesterSelect.addEventListener("change", updateDependentFilters);
    yearSelect.addEventListener("change", updateDependentFilters);
    divisionSelect.addEventListener("change", updateDependentFilters);

    fetch("api/approved.php", { cache: "no-store" })
        .then(async response => {
            const result = await response.json();
            if (!response.ok) throw new Error(result.error || "Approved timetables could not be loaded.");
            records.push(...(Array.isArray(result.timetables) ? result.timetables : []));
            render();
        })
        .catch(exception => {
            message.textContent = exception.message || "Approved timetables could not be loaded.";
            message.classList.add("error");
        });
})();
