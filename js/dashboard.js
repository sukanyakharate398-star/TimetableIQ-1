(() => {
    const form = document.getElementById("dashboard-form");
    const departmentSelect = document.getElementById("department");
    const semesterSelect = document.getElementById("semester");
    const yearSelect = document.getElementById("academic-year");
    const divisionCount = document.getElementById("division-count");
    const labCount = document.getElementById("lab-count");
    const batchCount = document.getElementById("batch-count");
    const divisionFields = document.getElementById("division-fields");
    const subjectFields = document.getElementById("subject-fields");
    const labFields = document.getElementById("lab-fields");
    const batchFields = document.getElementById("batch-fields");
    const message = document.getElementById("dashboard-message");
    const subjectMessage = document.getElementById("subject-message");
    let subjectSequence = 0;
    let previousSelection = "";

    function currentSelection() {
        return [departmentSelect.value, semesterSelect.value, yearSelect.value].join("|");
    }

    function setMessage(text, isError) {
        message.textContent = text;
        message.classList.toggle("success", !isError && Boolean(text));
    }

    function createLabeledField(labelText, control, id, type = "field") {
        const wrapper = document.createElement("div");
        wrapper.className = type;
        const label = document.createElement("label");
        label.htmlFor = id;
        label.textContent = labelText;
        control.id = id;
        wrapper.append(label, control);
        return wrapper;
    }

    function createInput(id, name, value, placeholder, type = "text") {
        const input = document.createElement("input");
        input.id = id;
        input.name = name;
        input.type = type;
        input.value = value || "";
        input.placeholder = placeholder;
        input.required = true;
        return input;
    }

    function updateSemesters(selectedValue = semesterSelect.value) {
        const department = departmentSelect.value;
        const semesters = department === "BASIC SCIENCE" ? [1, 2] : department ? [3, 4, 5, 6, 7, 8] : [];
        semesterSelect.replaceChildren(new Option(
            department ? "Select Semester" : "Select Department First",
            ""
        ));
        semesters.forEach(number => {
            const value = "Semester " + number;
            semesterSelect.add(new Option(value, value));
        });
        if (semesters.some(number => "Semester " + number === selectedValue)) {
            semesterSelect.value = selectedValue;
        }
    }

    function updateAcademicYears(selectedValue = "") {
        yearSelect.replaceChildren();
        // PROGRAMMER INPUT: Extend this range when future academic years need to be offered.
        for (let startYear = 2026; startYear <= 2030; startYear++) {
            const value = startYear + "-" + String(startYear + 1).slice(-2);
            yearSelect.add(new Option(value, value));
        }
        yearSelect.value = selectedValue || yearSelect.options[0]?.value || "";
    }

    function captureDivisionValues() {
        return [...divisionFields.querySelectorAll(".division-card")].map(card => ({
            name: card.querySelector(".division-name").value,
            classroom: card.querySelector(".division-classroom").value
        }));
    }

    function renderDivisions(values = []) {
        const count = Number(divisionCount.value);
        divisionFields.replaceChildren();
        for (let index = 0; index < count; index++) {
            const division = values[index] || {};
            const card = document.createElement("article");
            card.className = "division-card";
            const heading = document.createElement("h3");
            heading.textContent = "Division " + (index + 1);
            const name = createInput(
                "division-name-" + index,
                "divisions[" + index + "][name]",
                division.name,
                "For example, Division A"
            );
            name.className = "division-name";
            const classroom = createInput(
                "division-classroom-" + index,
                "divisions[" + index + "][classroom]",
                division.classroom,
                "For example, A101"
            );
            classroom.className = "division-classroom";
            card.append(
                heading,
                createLabeledField("Division Name", name, name.id),
                createLabeledField("Classroom", classroom, classroom.id)
            );
            divisionFields.appendChild(card);
        }
        updateBatchDivisionOptions();
    }

    function captureSubjectValues() {
        return [...subjectFields.querySelectorAll(".subject-card")].map(card => ({
            name: card.querySelector(".subject-name").value,
            code: card.querySelector(".subject-code").value,
            faculty: card.querySelector(".subject-faculty").value,
            periodsPerWeek: card.querySelector(".periods-per-week").value,
            durationHours: card.querySelector(".duration-hours").value
        }));
    }

    function renderSubject(subject = {}) {
        const index = ++subjectSequence;
        const card = document.createElement("article");
        card.className = "subject-card";

        const name = createInput("subject-name-" + index, "", subject.name, "Subject name");
        name.className = "subject-name";
        const code = createInput("subject-code-" + index, "", subject.code, "Subject code");
        code.className = "subject-code";
        const faculty = createInput("subject-faculty-" + index, "", subject.faculty, "Faculty name");
        faculty.className = "subject-faculty";

        const weeklyPeriods = createInput(
            "subject-weekly-" + index, "", subject.periodsPerWeek, "Periods each week", "number"
        );
        weeklyPeriods.className = "periods-per-week";
        weeklyPeriods.min = "1";
        weeklyPeriods.max = "36";
        weeklyPeriods.step = "1";

        const duration = document.createElement("select");
        duration.className = "duration-hours";
        duration.required = true;
        duration.add(new Option("Select Duration", ""));
        duration.add(new Option("1 Hour (Theory)", "1"));
        duration.add(new Option("2 Hours (Practical / Lab)", "2"));
        duration.value = subject.durationHours ? String(subject.durationHours) : "";

        const remove = document.createElement("button");
        remove.type = "button";
        remove.className = "remove-button";
        remove.textContent = "Remove Subject";
        remove.setAttribute("aria-label", "Remove subject " + index);
        remove.addEventListener("click", () => {
            card.remove();
            subjectMessage.textContent = "";
        });

        card.append(
            createLabeledField("Subject Name", name, name.id),
            createLabeledField("Subject Code", code, code.id),
            createLabeledField("Faculty Name", faculty, faculty.id),
            createLabeledField("Periods Per Week", weeklyPeriods, weeklyPeriods.id),
            createLabeledField("Number of Hours", duration, "duration-hours-" + index),
            remove
        );
        subjectFields.appendChild(card);
    }

    function renderSubjects(subjects = []) {
        subjectFields.replaceChildren();
        subjectSequence = 0;
        subjects.forEach(renderSubject);
        subjectMessage.textContent = "";
    }

    function captureLabValues() {
        return [...labFields.querySelectorAll(".lab-name")].map(input => input.value);
    }

    function renderLabs(values = []) {
        labFields.replaceChildren();
        for (let index = 0; index < Number(labCount.value); index++) {
            const input = createInput(
                "lab-name-" + index, "laboratories[" + index + "][name]",
                values[index], "Enter lab name"
            );
            input.className = "lab-name";
            const card = document.createElement("article");
            card.className = "lab-card";
            card.append(createLabeledField("Lab " + (index + 1) + " Name", input, input.id));
            labFields.appendChild(card);
        }
    }

    function captureBatchValues() {
        return [...batchFields.querySelectorAll(".batch-card")].map(card => ({
            batchName: card.querySelector(".batch-name").value,
            startingUsn: card.querySelector(".starting-usn").value,
            endingUsn: card.querySelector(".ending-usn").value,
            divisionIndex: Number(card.querySelector(".batch-division").value)
        }));
    }

    function divisionLabel(index, division) {
        return division?.name.trim() || "Division " + (index + 1);
    }

    function populateDivisionOptions(select, selectedIndex) {
        const divisions = captureDivisionValues();
        select.replaceChildren();
        divisions.forEach((division, index) => {
            select.add(new Option(divisionLabel(index, division), String(index)));
        });
        const index = Number(selectedIndex);
        select.value = String(Number.isInteger(index) && index >= 0 && index < divisions.length ? index : 0);
    }

    function updateBatchDivisionOptions() {
        batchFields.querySelectorAll(".batch-division").forEach(select => {
            populateDivisionOptions(select, select.value);
        });
        renderBatchSummary();
    }

    function renderBatchSummary() {
        const table = document.getElementById("batch-summary");
        const batches = captureBatchValues();
        const divisions = captureDivisionValues();
        const head = document.createElement("thead");
        const headingRow = document.createElement("tr");
        ["Division", "Batch Name", "Starting USN", "Ending USN"].forEach(label => {
            const heading = document.createElement("th");
            heading.scope = "col";
            heading.textContent = label;
            headingRow.appendChild(heading);
        });
        head.appendChild(headingRow);

        const body = document.createElement("tbody");
        batches.forEach(batch => {
            const row = document.createElement("tr");
            [
                divisionLabel(batch.divisionIndex, divisions[batch.divisionIndex]),
                batch.batchName,
                batch.startingUsn,
                batch.endingUsn
            ].forEach(value => {
                const cell = document.createElement("td");
                cell.textContent = value;
                row.appendChild(cell);
            });
            body.appendChild(row);
        });
        table.replaceChildren(head, body);
    }

    function renderBatches(values = []) {
        const count = Number(batchCount.value);
        batchFields.replaceChildren();
        if (!Number.isInteger(count) || count < 1 || count > 10) {
            renderBatchSummary();
            return;
        }
        for (let index = 0; index < count; index++) {
            const batch = values[index] || {};
            const card = document.createElement("article");
            card.className = "batch-card";
            const heading = document.createElement("h3");
            heading.textContent = "Batch " + (index + 1);
            const previousName = String(batch.batchName || batch.name || "").trim();
            const batchName = /^(Division|Batch)\s+\d+$/i.test(previousName)
                ? "B" + (index + 1)
                : previousName || "B" + (index + 1);

            const name = createInput(
                "batch-name-" + index, "batches[" + index + "][batchName]",
                batchName, "For example, B" + (index + 1)
            );
            name.className = "batch-name";
            const division = document.createElement("select");
            division.id = "batch-division-" + index;
            division.name = "batches[" + index + "][divisionIndex]";
            division.className = "batch-division";
            division.required = true;
            populateDivisionOptions(division, batch.divisionIndex);
            const start = createInput(
                "batch-from-" + index, "batches[" + index + "][startingUsn]",
                batch.startingUsn, "Starting USN"
            );
            start.className = "starting-usn";
            const end = createInput(
                "batch-to-" + index, "batches[" + index + "][endingUsn]",
                batch.endingUsn, "Ending USN"
            );
            end.className = "ending-usn";
            card.append(
                heading,
                createLabeledField("Batch Name", name, name.id),
                createLabeledField("Division", division, division.id),
                createLabeledField("Starting USN", start, start.id),
                createLabeledField("Ending USN", end, end.id)
            );
            batchFields.appendChild(card);
        }
        renderBatchSummary();
    }

    function collectConfiguration() {
        return {
            department: departmentSelect.value,
            semester: semesterSelect.value,
            academicYear: yearSelect.value,
            divisions: captureDivisionValues(),
            subjects: captureSubjectValues(),
            laboratories: captureLabValues().map(name => ({ name: name.trim() })),
            batches: captureBatchValues()
        };
    }

    function validateConfiguration(configuration) {
        if (!form.reportValidity()) {
            return "Complete all required fields before continuing.";
        }
        if (!configuration.subjects.length) {
            return "Add at least one subject before continuing.";
        }
        for (const subject of configuration.subjects) {
            const periods = Number(subject.periodsPerWeek);
            const duration = Number(subject.durationHours);
            if (!Number.isInteger(periods) || periods < 1 || periods > 36) {
                return "Periods per week must be a whole number between 1 and 36.";
            }
            if (duration === 2 && periods % 2 !== 0) {
                return subject.name + " has a two-hour duration; weekly periods must be a multiple of 2.";
            }
        }
        if (configuration.batches.length !== Number(batchCount.value)) {
            return "The number of batch entries must match Number of Batches.";
        }
        const batchNames = configuration.batches.map(batch => batch.batchName.trim().toLocaleLowerCase());
        if (new Set(batchNames).size !== batchNames.length) {
            return "Each batch must have a unique name.";
        }
        if (configuration.batches.some(batch =>
            !Number.isInteger(batch.divisionIndex) ||
            batch.divisionIndex < 0 ||
            batch.divisionIndex >= configuration.divisions.length
        )) {
            return "Select a valid division for every batch.";
        }
        if (configuration.divisions.some((_, index) =>
            !configuration.batches.some(batch => batch.divisionIndex === index)
        )) {
            return "Assign at least one batch to every division.";
        }
        if (configuration.subjects.some(subject => Number(subject.durationHours) === 2) &&
            configuration.laboratories.length === 0) {
            return "Add at least one laboratory for the two-hour practical subjects.";
        }
        return "";
    }

    async function saveConfiguration(configuration) {
        const response = await fetch("api/configuration.php", {
            method: "POST",
            credentials: "same-origin",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify(configuration)
        });
        const result = await response.json();
        if (!response.ok) {
            throw new Error(result.error || "The configuration could not be saved.");
        }
    }

    async function loadConfiguration() {
        const response = await fetch("api/configuration.php", { credentials: "same-origin" });
        const result = await response.json();
        if (!response.ok) {
            throw new Error(result.error || "The saved configuration could not be loaded.");
        }
        const configuration = result.configuration;
        if (!configuration) {
            renderDivisions([{}]);
            renderLabs([]);
            renderBatches([{}]);
            return;
        }

        departmentSelect.value = configuration.department || "";
        updateSemesters(configuration.semester || "");
        updateAcademicYears(configuration.academicYear || "");
        divisionCount.value = String(Math.max(1, (configuration.divisions || []).length));
        labCount.value = String((configuration.laboratories || []).length);
        batchCount.value = String(Math.max(1, (configuration.batches || []).length));
        renderDivisions(configuration.divisions || [{}]);
        renderSubjects(configuration.subjects || []);
        renderLabs((configuration.laboratories || []).map(lab => lab.name));
        renderBatches(configuration.batches || [{}]);
    }

    departmentSelect.addEventListener("change", () => {
        const hasSubjects = subjectFields.children.length > 0;
        if (hasSubjects && !window.confirm(
            "Subject details will be retained for the new selection. Continue changing department?"
        )) {
            departmentSelect.value = previousSelection.split("|")[0] || "";
            return;
        }
        updateSemesters("");
        previousSelection = currentSelection();
    });

    semesterSelect.addEventListener("change", () => {
        const hasSubjects = subjectFields.children.length > 0;
        if (hasSubjects && !window.confirm(
            "Subject details will be retained for the new selection. Continue changing semester?"
        )) {
            semesterSelect.value = previousSelection.split("|")[1] || "";
            return;
        }
        previousSelection = currentSelection();
    });

    yearSelect.addEventListener("change", () => {
        previousSelection = currentSelection();
    });

    divisionCount.addEventListener("change", () => renderDivisions(captureDivisionValues()));
    divisionFields.addEventListener("input", updateBatchDivisionOptions);
    labCount.addEventListener("change", () => renderLabs(captureLabValues()));
    batchCount.addEventListener("change", () => {
        const count = Number(batchCount.value);
        if (!Number.isInteger(count) || count < 1 || count > 10) {
            setMessage("Number of Batches must be a whole number between 1 and 10.", true);
            return;
        }
        setMessage("", true);
        renderBatches(captureBatchValues());
    });
    batchFields.addEventListener("input", renderBatchSummary);
    batchFields.addEventListener("change", renderBatchSummary);
    document.getElementById("add-subject").addEventListener("click", () => renderSubject());
    form.addEventListener("submit", async event => {
        event.preventDefault();
        setMessage("", true);
        const configuration = collectConfiguration();
        const error = validateConfiguration(configuration);
        if (error) {
            setMessage(error, true);
            document.getElementById("dashboard-message").scrollIntoView({ block: "center" });
            return;
        }
        try {
            await saveConfiguration(configuration);
            window.location.href = "review.php";
        } catch (exception) {
            setMessage(exception.message, true);
        }
    });

    (async () => {
        updateAcademicYears();
        try {
            await loadConfiguration();
            previousSelection = currentSelection();
        } catch (exception) {
            setMessage(exception.message, true);
        }
    })();
})();
