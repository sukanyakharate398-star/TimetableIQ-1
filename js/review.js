(() => {
    const DAYS = ["Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday"];
    // FIXED TIMINGS: Update this schedule only when the college officially changes its daily timetable.
    const COLUMNS = [
        { label: "Period 1", time: "9:30 AM - 10:30 AM", kind: "teaching", index: 0 },
        { label: "Period 2", time: "10:30 AM - 11:30 AM", kind: "teaching", index: 1 },
        { label: "Short Break", time: "11:30 AM - 11:45 AM", kind: "break", index: 2 },
        { label: "Period 3", time: "11:45 AM - 12:45 PM", kind: "teaching", index: 3 },
        { label: "Period 4", time: "12:45 PM - 1:30 PM", kind: "teaching", index: 4 },
        { label: "Lunch Break", time: "1:30 PM - 2:15 PM", kind: "lunch", index: 5 },
        { label: "Period 5", time: "2:15 PM - 3:15 PM", kind: "teaching", index: 6 },
        { label: "Period 6", time: "3:15 PM - 4:15 PM", kind: "teaching", index: 7 }
    ];
    const TEACHING_COLUMNS = [0, 1, 3, 4, 6, 7];
    // Only the two-hour windows whose actual supplied times add up to two hours are accepted.
    const TWO_HOUR_BLOCKS = [[0, 1], [6, 7]];
    const $ = id => document.getElementById(id);
    let configuration;
    let timetableDraft = null;
    let generationSeed = 0;

    function showMessage(text, success = false) {
        $("review-message").textContent = text;
        $("review-message").classList.toggle("success-message", success);
    }

    function addSummary(labelText, valueText) {
        const label = document.createElement("dt");
        label.textContent = labelText;
        const value = document.createElement("dd");
        value.textContent = valueText || "Not provided";
        $("configuration-summary").append(label, value);
    }

    function renderSummary() {
        $("configuration-summary").replaceChildren();
        addSummary("Department", configuration.department);
        addSummary("Semester", configuration.semester);
        addSummary("Academic Year", configuration.academicYear);
        addSummary("Working Days", DAYS.join(", "));
        addSummary("Divisions", configuration.divisions.map(item => item.name + " (" + item.classroom + ")").join("; "));
        addSummary("Subjects", String(configuration.subjects.length));
        addSummary("Labs", configuration.laboratories.map(item => item.name).join(", "));
        addSummary("Batches", String(configuration.batches.length));
    }

    function validateConfiguration(config) {
        if (!config.department || !config.semester || !config.academicYear) {
            return "Return to the dashboard and select a department, semester and academic year.";
        }
        if (!Array.isArray(config.divisions) || !config.divisions.length ||
            !Array.isArray(config.subjects) || !config.subjects.length ||
            !Array.isArray(config.batches) || !config.batches.length) {
            return "The saved configuration is missing divisions, subjects or batches.";
        }

        const rooms = new Set();
        const divisionNames = new Set();
        for (const division of config.divisions) {
            const name = String(division.name || "").trim();
            const classroom = String(division.classroom || "").trim();
            if (!name || !classroom || !/^[A-Za-z0-9 -]+$/.test(classroom)) {
                return "Every division needs a name and an alphanumeric classroom identifier.";
            }
            if (divisionNames.has(name.toLocaleLowerCase())) {
                return "Division names must be unique.";
            }
            if (rooms.has(classroom.toLocaleLowerCase())) {
                return "Assign a different classroom to each division.";
            }
            divisionNames.add(name.toLocaleLowerCase());
            rooms.add(classroom.toLocaleLowerCase());
        }

        let periodsPerDivision = 0;
        let practicalSessions = 0;
        const facultyPeriods = new Map();
        const facultyNames = new Map();
        for (const subject of config.subjects) {
            const periods = Number(subject.periodsPerWeek);
            const duration = Number(subject.durationHours);
            if (!subject.name || !subject.code || !subject.faculty ||
                !Number.isInteger(periods) || periods < 1 || periods > 36 ||
                ![1, 2].includes(duration)) {
                return "Complete every subject name, code, faculty, weekly period count and duration.";
            }
            if (periods % duration !== 0) {
                return subject.name + " has a " + duration + "-hour duration; weekly periods must be divisible by " + duration + ".";
            }
            if (duration === 1) {
                periodsPerDivision += periods;
            } else {
                practicalSessions += periods / 2;
                periodsPerDivision += periods;
            }
            const facultyKey = subject.faculty.toLocaleLowerCase();
            facultyNames.set(facultyKey, subject.faculty);
            const facultyMultiplier = config.divisions.length;
            facultyPeriods.set(
                facultyKey,
                (facultyPeriods.get(facultyKey) || 0) + periods * facultyMultiplier
            );
        }
        if (periodsPerDivision > 36) {
            return "Each division requires " + periodsPerDivision + " non-overlapping teaching periods, but the week has only 36 teaching slots.";
        }
        if (practicalSessions > TWO_HOUR_BLOCKS.length * DAYS.length) {
            return "Each division's practical workload exceeds the available consecutive two-hour periods.";
        }
        if (practicalSessions && !config.laboratories.length) {
            return "At least one named laboratory is required for two-hour practical subjects.";
        }
        for (const [faculty, requiredPeriods] of facultyPeriods) {
            if (requiredPeriods > DAYS.length * TEACHING_COLUMNS.length) {
                return "Faculty " + facultyNames.get(faculty) + " is assigned " + requiredPeriods + " periods, exceeding the weekly capacity of 36.";
            }
        }
        const totalPracticalSessions = practicalSessions * config.divisions.length;
        const laboratoryCapacity = config.laboratories.length * DAYS.length * TWO_HOUR_BLOCKS.length;
        if (totalPracticalSessions > laboratoryCapacity) {
            return "The practical workload exceeds the available laboratory two-hour blocks.";
        }
        if (config.laboratories.some(lab => !String(lab.name || "").trim())) {
            return "Every selected laboratory needs a name.";
        }
        if (config.batches.length > 10 || config.batches.some(batch =>
            !String(batch.batchName || "").trim() ||
            !String(batch.startingUsn || "").trim() ||
            !String(batch.endingUsn || "").trim() ||
            !Number.isInteger(Number(batch.divisionIndex)) ||
            Number(batch.divisionIndex) < 0 ||
            Number(batch.divisionIndex) >= config.divisions.length
        )) {
            return "Enter a name, division, starting USN and ending USN for every batch.";
        }
        if (config.divisions.some((_, index) =>
            !config.batches.some(batch => Number(batch.divisionIndex) === index)
        )) {
            return "Assign at least one batch to every division.";
        }
        return "";
    }

    function makeActivities(config) {
        const activities = [];
        let id = 0;
        const subjects = config.subjects.map((subject, index) => ({
            subjectId: "subject-" + index,
            name: subject.name,
            code: subject.code,
            faculty: subject.faculty,
            periodsPerWeek: Number(subject.periodsPerWeek),
            durationHours: Number(subject.durationHours)
        }));

        config.divisions.forEach((division, divisionIndex) => {
            subjects.forEach(subject => {
                const sessionCount = subject.periodsPerWeek / subject.durationHours;
                if (subject.durationHours === 1) {
                    for (let session = 0; session < sessionCount; session++) {
                        activities.push({
                            id: "session-" + id++,
                            subject,
                            division,
                            divisionIndex,
                            durationHours: 1,
                            kind: "theory"
                        });
                    }
                    return;
                }

                for (let session = 0; session < sessionCount; session++) {
                    activities.push({
                        id: "session-" + id++,
                        subject,
                        division,
                        divisionIndex,
                        durationHours: 2,
                        kind: "practical"
                    });
                }
            });
        });

        const facultyLoad = new Map();
        activities.forEach(activity => {
            const key = activity.subject.faculty.toLocaleLowerCase();
            facultyLoad.set(key, (facultyLoad.get(key) || 0) + 1);
        });
        activities.sort((first, second) =>
            second.durationHours - first.durationHours ||
            (facultyLoad.get(second.subject.faculty.toLocaleLowerCase()) -
                facultyLoad.get(first.subject.faculty.toLocaleLowerCase()))
        );
        return { activities, subjects };
    }

    function makeCandidates(activity, seed, activityIndex) {
        const candidates = [];
        if (activity.durationHours === 1) {
            DAYS.forEach((day, dayIndex) => {
                TEACHING_COLUMNS.forEach(columnIndex => {
                    candidates.push({ day, dayIndex, columns: [columnIndex], laboratory: "" });
                });
            });
        } else {
            DAYS.forEach((day, dayIndex) => {
                TWO_HOUR_BLOCKS.forEach(columns => {
                    configuration.laboratories.forEach(laboratory => {
                        candidates.push({ day, dayIndex, columns, laboratory: laboratory.name });
                    });
                });
            });
        }
        const offset = candidates.length ? (seed * 7 + activityIndex * 11) % candidates.length : 0;
        return candidates.slice(offset).concat(candidates.slice(0, offset));
    }

    function busyKeys(activity, candidate, columnIndex) {
        const key = candidate.dayIndex + "|" + columnIndex;
        const divisionKey = activity.divisionIndex + "|" + key;
        return {
            faculty: "faculty|" + key + "|" + activity.subject.faculty.toLocaleLowerCase(),
            divisionWide: "division-wide|" + divisionKey,
            room: "room|" + key + "|" + activity.division.classroom.toLocaleLowerCase(),
            laboratory: activity.kind === "practical"
                ? "laboratory|" + key + "|" + candidate.laboratory.toLocaleLowerCase()
                : ""
        };
    }

    function createScheduler(config, activities, seed) {
        const occupied = new Set();
        const subjectPositionLoads = new Map();
        const subjectPhaseLoads = new Map();
        const subjectDayLoads = new Map();
        const facultyPositionLoads = new Map();
        const facultyPhaseLoads = new Map();
        const facultyDayLoads = new Map();
        const divisionDayLoads = new Map();
        const subjectRequirements = new Map();
        const facultyRequirements = new Map();
        const divisionRequirements = new Map();
        const workLimit = 2000000;
        const attempts = 6;
        const attemptWorkLimit = Math.floor(workLimit / attempts);
        let work = 0;
        let searchLimitReached = false;

        activities.forEach(activity => {
            const subjectKey = activity.divisionIndex + "|" + activity.subject.subjectId;
            const facultyKey = activity.subject.faculty.toLocaleLowerCase();
            const divisionKey = String(activity.divisionIndex);
            subjectRequirements.set(
                subjectKey,
                (subjectRequirements.get(subjectKey) || 0) + activity.durationHours
            );
            facultyRequirements.set(
                facultyKey,
                (facultyRequirements.get(facultyKey) || 0) + activity.durationHours
            );
            divisionRequirements.set(
                divisionKey,
                (divisionRequirements.get(divisionKey) || 0) + activity.durationHours
            );
        });

        function clearState() {
            occupied.clear();
            subjectPositionLoads.clear();
            subjectPhaseLoads.clear();
            subjectDayLoads.clear();
            facultyPositionLoads.clear();
            facultyPhaseLoads.clear();
            facultyDayLoads.clear();
            divisionDayLoads.clear();
        }

        function subjectKey(activity) {
            return activity.divisionIndex + "|" + activity.subject.subjectId;
        }

        function subjectDayKey(activity, candidate) {
            return subjectKey(activity) + "|" + candidate.dayIndex;
        }

        function divisionDayKey(activity, candidate) {
            return activity.divisionIndex + "|" + candidate.dayIndex;
        }

        function changeCount(map, key, amount) {
            const next = (map.get(key) || 0) + amount;
            if (next === 0) map.delete(key);
            else map.set(key, next);
        }

        function canPlace(activity, candidate) {
            return candidate.columns.every(columnIndex => {
                const keys = busyKeys(activity, candidate, columnIndex);
                if (occupied.has(keys.faculty) || occupied.has(keys.divisionWide)) return false;
                return activity.kind === "theory"
                    ? !occupied.has(keys.room)
                    : !occupied.has(keys.laboratory);
            });
        }

        function reserve(activity, candidate, shouldReserve) {
            candidate.columns.forEach(columnIndex => {
                const keys = busyKeys(activity, candidate, columnIndex);
                const activityKeys = [keys.faculty, keys.divisionWide];
                activityKeys.push(activity.kind === "theory" ? keys.room : keys.laboratory);
                activityKeys.forEach(key => shouldReserve ? occupied.add(key) : occupied.delete(key));
            });

            const direction = shouldReserve ? 1 : -1;
            const faculty = activity.subject.faculty.toLocaleLowerCase();
            changeCount(subjectDayLoads, subjectDayKey(activity, candidate), direction * activity.durationHours);
            changeCount(facultyDayLoads, faculty + "|" + candidate.dayIndex, direction * activity.durationHours);
            changeCount(divisionDayLoads, divisionDayKey(activity, candidate), direction * activity.durationHours);
            candidate.columns.forEach(columnIndex => {
                const position = TEACHING_COLUMNS.indexOf(columnIndex);
                const phase = Math.floor(position / 2);
                changeCount(
                    subjectPositionLoads,
                    subjectKey(activity) + "|" + position,
                    direction
                );
                changeCount(subjectPhaseLoads, subjectKey(activity) + "|" + phase, direction);
                changeCount(facultyPositionLoads, faculty + "|" + position, direction);
                changeCount(facultyPhaseLoads, faculty + "|" + phase, direction);
            });
        }

        function squareDelta(current, amount, target) {
            return Math.pow(current + amount - target, 2) - Math.pow(current - target, 2);
        }

        function candidateScore(activity, candidate) {
            const subject = subjectKey(activity);
            const faculty = activity.subject.faculty.toLocaleLowerCase();
            const subjectTarget = subjectRequirements.get(subject) / TEACHING_COLUMNS.length;
            const facultyTarget = facultyRequirements.get(faculty) / TEACHING_COLUMNS.length;
            const subjectPhaseTarget = subjectRequirements.get(subject) / 3;
            const facultyPhaseTarget = facultyRequirements.get(faculty) / 3;
            const divisionTarget = divisionRequirements.get(String(activity.divisionIndex)) / DAYS.length;
            let score = squareDelta(
                subjectDayLoads.get(subjectDayKey(activity, candidate)) || 0,
                activity.durationHours,
                subjectTarget
            ) * 2;
            score += squareDelta(
                facultyDayLoads.get(faculty + "|" + candidate.dayIndex) || 0,
                activity.durationHours,
                facultyRequirements.get(faculty) / DAYS.length
            );
            score += squareDelta(
                divisionDayLoads.get(divisionDayKey(activity, candidate)) || 0,
                activity.durationHours,
                divisionTarget
            ) * 0.25;

            candidate.columns.forEach(columnIndex => {
                const position = TEACHING_COLUMNS.indexOf(columnIndex);
                score += squareDelta(
                    subjectPositionLoads.get(subject + "|" + position) || 0,
                    1,
                    subjectTarget
                ) * 4;
                score += squareDelta(
                    facultyPositionLoads.get(faculty + "|" + position) || 0,
                    1,
                    facultyTarget
                ) * 1.25;
                const phase = Math.floor(position / 2);
                score += squareDelta(
                    subjectPhaseLoads.get(subject + "|" + phase) || 0,
                    1,
                    subjectPhaseTarget
                ) * 2;
                score += squareDelta(
                    facultyPhaseLoads.get(faculty + "|" + phase) || 0,
                    1,
                    facultyPhaseTarget
                ) * 0.5;
            });
            return score;
        }

        function currentFairnessScore() {
            let score = 0;
            subjectRequirements.forEach((required, key) => {
                const target = required / TEACHING_COLUMNS.length;
                for (let position = 0; position < TEACHING_COLUMNS.length; position++) {
                    score += Math.pow((subjectPositionLoads.get(key + "|" + position) || 0) - target, 2) * 4;
                }
                for (let phase = 0; phase < 3; phase++) {
                    score += Math.pow((subjectPhaseLoads.get(key + "|" + phase) || 0) - required / 3, 2) * 2;
                }
                for (let day = 0; day < DAYS.length; day++) {
                    score += Math.pow((subjectDayLoads.get(key + "|" + day) || 0) - required / DAYS.length, 2) * 2;
                }
            });
            facultyRequirements.forEach((required, key) => {
                const target = required / TEACHING_COLUMNS.length;
                for (let position = 0; position < TEACHING_COLUMNS.length; position++) {
                    score += Math.pow((facultyPositionLoads.get(key + "|" + position) || 0) - target, 2) * 1.25;
                }
                for (let phase = 0; phase < 3; phase++) {
                    score += Math.pow((facultyPhaseLoads.get(key + "|" + phase) || 0) - required / 3, 2) * 0.5;
                }
                for (let day = 0; day < DAYS.length; day++) {
                    score += Math.pow((facultyDayLoads.get(key + "|" + day) || 0) - required / DAYS.length, 2);
                }
            });
            divisionRequirements.forEach((required, key) => {
                for (let day = 0; day < DAYS.length; day++) {
                    score += Math.pow((divisionDayLoads.get(key + "|" + day) || 0) - required / DAYS.length, 2) * 0.25;
                }
            });
            return score;
        }

        function equivalentActivityKey(activity) {
            return subjectKey(activity) + "|" + activity.kind;
        }

        function selectMostConstrained(unassigned, attemptSeed, attemptStart) {
            let selectedIndex = -1;
            let selectedCandidates = null;
            const practicalsRemain = [...unassigned].some(index => activities[index].kind === "practical");
            const consideredEquivalentActivities = new Set();
            for (const activityIndex of unassigned) {
                const activity = activities[activityIndex];
                if (practicalsRemain && activity.kind !== "practical") continue;
                const equivalentKey = equivalentActivityKey(activity);
                if (consideredEquivalentActivities.has(equivalentKey)) continue;
                consideredEquivalentActivities.add(equivalentKey);
                const candidates = [];
                for (const candidate of makeCandidates(activity, attemptSeed, activityIndex)) {
                    work++;
                    if (work > workLimit || work - attemptStart > attemptWorkLimit) return null;
                    if (canPlace(activity, candidate)) candidates.push(candidate);
                }
                if (selectedCandidates === null || candidates.length < selectedCandidates.length) {
                    selectedIndex = activityIndex;
                    selectedCandidates = candidates;
                }
                if (!candidates.length) return { activityIndex, candidates };
            }
            if (selectedCandidates === null) return null;
            selectedCandidates.sort((first, second) =>
                candidateScore(activities[selectedIndex], first) -
                candidateScore(activities[selectedIndex], second)
            );
            return { activityIndex: selectedIndex, candidates: selectedCandidates };
        }

        function solvePass(attemptSeed, attemptStart) {
            const placements = new Array(activities.length);
            const unassigned = new Set(activities.map((_, index) => index));
            const stack = [];
            let selected = selectMostConstrained(unassigned, attemptSeed, attemptStart);
            if (!selected || !selected.candidates.length) return null;
            stack.push({ ...selected, nextCandidate: 0, chosen: null });

            let solved = false;
            try {
                while (stack.length) {
                    work++;
                    if (work > workLimit || work - attemptStart > attemptWorkLimit) return null;
                    const frame = stack[stack.length - 1];
                    if (frame.chosen) {
                        reserve(activities[frame.activityIndex], frame.chosen, false);
                        placements[frame.activityIndex] = null;
                        unassigned.add(frame.activityIndex);
                        frame.chosen = null;
                    }
                    if (frame.nextCandidate >= frame.candidates.length) {
                        stack.pop();
                        continue;
                    }

                    const candidate = frame.candidates[frame.nextCandidate++];
                    const activity = activities[frame.activityIndex];
                    if (!canPlace(activity, candidate)) continue;
                    reserve(activity, candidate, true);
                    placements[frame.activityIndex] = candidate;
                    unassigned.delete(frame.activityIndex);
                    frame.chosen = candidate;
                    if (!unassigned.size) {
                        solved = true;
                        return placements;
                    }

                    const next = selectMostConstrained(unassigned, attemptSeed, attemptStart);
                    if (next && next.candidates.length) {
                        stack.push({ ...next, nextCandidate: 0, chosen: null });
                    }
                }
                return null;
            } finally {
                if (!solved) clearState();
            }
        }

        let bestPlacements = null;
        let bestScore = Infinity;
        for (let attempt = 0; attempt < attempts && work < workLimit; attempt++) {
            clearState();
            const attemptStart = work;
            const attemptSeed = seed + attempt * 17;
            const placements = solvePass(attemptSeed, attemptStart);
            if (placements) {
                const score = currentFairnessScore();
                if (score < bestScore) {
                    bestPlacements = placements;
                    bestScore = score;
                }
            }
            clearState();
            if (work - attemptStart >= attemptWorkLimit) searchLimitReached = true;
        }

        if (bestPlacements) return bestPlacements;
        if (work >= workLimit || searchLimitReached) {
            throw new Error(
                "The constraint search reached its work limit without finding a valid timetable. " +
                "The requirements may be feasible; check weekly workloads, faculty availability, division capacity, and laboratory availability."
            );
        }
        throw new Error(
            "No valid timetable could be assigned without a faculty, division, classroom, or laboratory conflict. " +
            "Check available practical blocks, faculty workloads, and total weekly periods."
        );
    }

    function buildDraft(config, seed) {
        const { activities, subjects } = makeActivities(config);
        const placements = createScheduler(config, activities, seed);
        const timetableByDivision = {};

        config.divisions.forEach((division, divisionIndex) => {
            timetableByDivision[division.name] = {};
            DAYS.forEach(day => {
                timetableByDivision[division.name][day] = Array.from({ length: COLUMNS.length }, (_, columnIndex) => {
                    if (columnIndex === 2) return { kind: "break", label: "Short Break" };
                    if (columnIndex === 5) return { kind: "lunch", label: "Lunch Break" };
                    return null;
                });
            });
        });

        activities.forEach((activity, index) => {
            const candidate = placements[index];
            const allocation = {
                sessionId: activity.id,
                subjectId: activity.subject.subjectId,
                subjectName: activity.subject.name,
                subjectCode: activity.subject.code,
                faculty: activity.subject.faculty,
                durationHours: activity.durationHours,
                kind: activity.kind,
                laboratory: candidate.laboratory
            };

            candidate.columns.forEach(columnIndex => {
                timetableByDivision[activity.division.name][candidate.day][columnIndex] = allocation;
            });
        });

        return {
            status: "draft",
            department: config.department,
            semester: config.semester,
            academicYear: config.academicYear,
            days: DAYS.slice(),
            columns: COLUMNS.map(column => ({ ...column })),
            divisions: config.divisions.map(division => division.name),
            divisionDetails: config.divisions,
            subjects,
            laboratories: config.laboratories,
            batches: config.batches.map((batch, index) => ({
                ...batch,
                batchName: String(batch.batchName || "").trim() || "B" + (index + 1),
                divisionIndex: Number(batch.divisionIndex) || 0
            })),
            timetableByDivision
        };
    }

    function appendCellText(cell, value, continuation = false) {
        if (value.kind === "break" || value.kind === "lunch") {
            cell.textContent = value.label;
            return;
        }
        if (!value.sessionId) {
            cell.textContent = "-";
            return;
        }
        cell.classList.toggle("practical-cell", value.durationHours === 2);
        const subject = document.createElement("span");
        subject.textContent = value.subjectName + " (" + value.subjectCode + ")";
        const faculty = document.createElement("small");
        faculty.textContent = value.faculty;
        cell.append(subject, faculty);
        if (value.durationHours === 2 && continuation) {
            const note = document.createElement("small");
            note.className = "continuation";
            note.textContent = "Continued practical";
            cell.appendChild(note);
        } else if (value.laboratory) {
            const details = document.createElement("small");
            details.textContent = value.laboratory;
            cell.appendChild(details);
        }
    }

    function renderGrid(container, className, grid) {
        const section = document.createElement("section");
        section.className = "division-preview";
        const heading = document.createElement("h3");
        heading.textContent = className;
        section.appendChild(heading);

        const wrapper = document.createElement("div");
        wrapper.className = "table-scroll";
        const table = document.createElement("table");
        table.className = "weekly-grid";
        const head = document.createElement("thead");
        const header = document.createElement("tr");
        const dayHeader = document.createElement("th");
        dayHeader.textContent = "Day";
        header.appendChild(dayHeader);
        COLUMNS.forEach(column => {
            const cell = document.createElement("th");
            cell.className = "period-heading";
            const label = document.createElement("span");
            label.textContent = column.label;
            const time = document.createElement("small");
            time.textContent = column.time;
            cell.append(label, time);
            header.appendChild(cell);
        });
        head.appendChild(header);
        table.appendChild(head);

        const body = document.createElement("tbody");
        DAYS.forEach(day => {
            const row = document.createElement("tr");
            const dayCell = document.createElement("th");
            dayCell.className = "day-cell";
            dayCell.textContent = day;
            row.appendChild(dayCell);
            for (let columnPosition = 0; columnPosition < COLUMNS.length; columnPosition++) {
                const column = COLUMNS[columnPosition];
                const cell = document.createElement("td");
                const value = grid[day][column.index];
                if (column.kind !== "teaching") {
                    cell.className = "break-cell";
                    cell.textContent = column.label;
                } else {
                    const nextColumn = COLUMNS[columnPosition + 1];
                    if (value && value.durationHours === 2 && nextColumn &&
                        nextColumn.kind === "teaching" &&
                        grid[day][nextColumn.index] &&
                        grid[day][nextColumn.index].sessionId === value.sessionId) {
                        cell.colSpan = 2;
                        columnPosition++;
                    }
                    appendCellText(cell, value || {});
                }
                row.appendChild(cell);
            }
            body.appendChild(row);
        });
        table.appendChild(body);
        wrapper.appendChild(table);
        section.appendChild(wrapper);
        container.appendChild(section);
    }

    function makeDetailsTable(headers, rows) {
        const table = document.createElement("table");
        table.className = "detail-table";
        const head = document.createElement("thead");
        const header = document.createElement("tr");
        headers.forEach(text => {
            const cell = document.createElement("th");
            cell.textContent = text;
            header.appendChild(cell);
        });
        head.appendChild(header);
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

    function subjectPeriodDistribution(draft, divisionName, subjectId) {
        const periodCounts = Array(TEACHING_COLUMNS.length).fill(0);
        const scheduledDays = [];
        const grid = draft.timetableByDivision[divisionName];
        DAYS.forEach(day => {
            let assignedToday = false;
            TEACHING_COLUMNS.forEach((columnIndex, periodIndex) => {
                const entry = grid[day][columnIndex];
                if (entry && entry.subjectId === subjectId) {
                    periodCounts[periodIndex]++;
                    assignedToday = true;
                }
            });
            if (assignedToday) scheduledDays.push(day);
        });
        return { periodCounts, scheduledDays };
    }

    function renderDraft(draft) {
        const container = $("timetable-preview");
        container.replaceChildren();
        draft.divisionDetails.forEach(division => {
            const divisionHeading = document.createElement("h3");
            divisionHeading.className = "batch-heading";
            divisionHeading.textContent = division.name + " | Classroom " + division.classroom;
            container.appendChild(divisionHeading);
            renderGrid(container, division.name + " Timetable", draft.timetableByDivision[division.name]);
        });

        const subjectRows = draft.divisionDetails.flatMap(division => draft.subjects.map(subject => {
            const distribution = subjectPeriodDistribution(draft, division.name, subject.subjectId);
            const assignedPeriods = distribution.periodCounts.reduce((total, count) => total + count, 0);
            return [
                division.name,
                subject.code,
                subject.name,
                subject.faculty,
                subject.periodsPerWeek,
                assignedPeriods,
                ...distribution.periodCounts,
                distribution.scheduledDays.join(", ")
            ];
        }));
        $("subject-summary").replaceChildren(makeDetailsTable(
            [
                "Division", "Subject Code", "Subject Name", "Faculty Name",
                "Required", "Assigned", "Period 1", "Period 2", "Period 3",
                "Period 4", "Period 5", "Period 6", "Scheduled Days"
            ],
            subjectRows
        ));
        const divisionNames = draft.divisionDetails.map(division => division.name);
        const batchRows = draft.batches.map(batch => [
            divisionNames[batch.divisionIndex] || "",
            batch.batchName,
            batch.startingUsn,
            batch.endingUsn
        ]);
        $("batch-summary").replaceChildren(makeDetailsTable(
            ["Division", "Batch Name", "Starting USN", "Ending USN"],
            batchRows
        ));
        $("preview-subtitle").textContent = [
            draft.department,
            draft.semester,
            draft.academicYear
        ].join(" | ");
        $("approval-message").textContent = "";
        $("preview-section").hidden = false;
    }

    async function generateTimetable() {
        showMessage("");
        const draftLabel = $("preview-section").querySelector(".draft-label");
        draftLabel.textContent = "Draft — not yet published";
        draftLabel.classList.remove("approved-label");
        const validation = validateConfiguration(configuration);
        if (validation) {
            showMessage(validation);
            return;
        }
        $("generate-timetable").disabled = true;
        $("regenerate-timetable").disabled = true;
        try {
            // Yield once so the interface can update before the bounded constraint search runs.
            await new Promise(resolve => setTimeout(resolve, 0));
            timetableDraft = buildDraft(configuration, generationSeed++);
            renderDraft(timetableDraft);
            showMessage("A valid draft was generated. Review it before approval.", true);
        } catch (exception) {
            timetableDraft = null;
            $("preview-section").hidden = true;
            showMessage(exception.message || "Timetable generation failed.");
        } finally {
            $("generate-timetable").disabled = false;
            $("regenerate-timetable").disabled = false;
        }
    }

    async function approveTimetable() {
        if (!timetableDraft) {
            showMessage("Generate a timetable draft before approving it.");
            return;
        }
        $("approve-timetable").disabled = true;
        showMessage("");
        try {
            const response = await fetch("api/approved.php", {
                method: "POST",
                credentials: "same-origin",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify(timetableDraft)
            });
            const result = await response.json();
            if (!response.ok) {
                throw new Error(result.error || "The timetable could not be approved.");
            }
            $("approval-message").textContent = "Timetable approved and published for students.";
            $("preview-section").querySelector(".draft-label").textContent = "Approved — published to students";
            $("preview-section").querySelector(".draft-label").classList.add("approved-label");
        } catch (exception) {
            showMessage(exception.message || "The timetable could not be approved.");
        } finally {
            $("approve-timetable").disabled = false;
        }
    }

    $("generate-timetable").addEventListener("click", generateTimetable);
    $("regenerate-timetable").addEventListener("click", () => {
        $("preview-section").querySelector(".draft-label").textContent = "Draft — not yet published";
        $("preview-section").querySelector(".draft-label").classList.remove("approved-label");
        generateTimetable();
    });
    $("approve-timetable").addEventListener("click", approveTimetable);

    fetch("api/configuration.php", { credentials: "same-origin" })
        .then(async response => {
            const result = await response.json();
            if (!response.ok) throw new Error(result.error || "Could not read the saved configuration.");
            if (!result.configuration) throw new Error("No saved configuration was found. Return to the dashboard and save the inputs.");
            configuration = result.configuration;
            configuration.batches = (configuration.batches || []).map((batch, index) => {
                const oldName = String(batch.batchName || batch.name || "").trim();
                return {
                    ...batch,
                    batchName: oldName && !/^(Division|Batch)\s+\d+$/i.test(oldName)
                        ? oldName
                        : "B" + (index + 1),
                    divisionIndex: Number.isInteger(Number(batch.divisionIndex))
                        ? Number(batch.divisionIndex)
                        : 0
                };
            });
            renderSummary();
        })
        .catch(exception => {
            showMessage(exception.message || "Could not load configuration.");
            $("generate-timetable").disabled = true;
        });
})();
