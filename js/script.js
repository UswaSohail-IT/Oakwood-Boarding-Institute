
// ==============================================
// OAKWOOD BOARDING INSTITUTE
// LAB 06 & LAB 07 - JAVASCRIPT
// PHP INTEGRATION VERSION
// ==============================================


// ==============================================
// 1. HOSTEL ROOM AVAILABILITY
// ==============================================

const hostelOptions = document.querySelectorAll(
    'input[name="hostel"]'
);

const roomAvailability = document.getElementById(
    "roomAvailability"
);

const hostelRooms = {
    "Cedar Hostel": ["101", "102"],
    "Pine Hostel": ["201", "202"],
    "Maple Hostel": ["301", "302"]
};

hostelOptions.forEach(function(option) {

    option.addEventListener("change", function() {

        const rooms = hostelRooms[this.value];

        if (rooms) {
            roomAvailability.textContent =
                this.value + ": Rooms " +
                rooms.join(" and ") +
                " - 3 seats available in each room.";
        }

    });

});


// ==============================================
// 2. LIVE CHARACTER COUNTER
// ==============================================

const motivation = document.getElementById("motivation");
const charCounter = document.getElementById("charCounter");

motivation.addEventListener("input", function() {

    const currentLength = motivation.value.length;

    charCounter.textContent =
        currentLength + " / 200 characters";

});


// ==============================================
// 3. TODAY'S MESS MENU
// ==============================================

const messMenuButton = document.getElementById("messMenuButton");
const messMenuDisplay = document.getElementById("messMenuDisplay");

const weeklyMenu = [

    {
        day: "Sunday",
        breakfast: "Halwa Puri",
        lunch: "Chicken Biryani",
        dinner: "Daal Chawal"
    },

    {
        day: "Monday",
        breakfast: "Eggs and Toast",
        lunch: "Chicken Karahi",
        dinner: "Vegetable Rice"
    },

    {
        day: "Tuesday",
        breakfast: "Paratha and Tea",
        lunch: "Daal Chawal",
        dinner: "Chicken Pulao"
    },

    {
        day: "Wednesday",
        breakfast: "Omelette and Toast",
        lunch: "Chicken Biryani",
        dinner: "Mixed Vegetables"
    },

    {
        day: "Thursday",
        breakfast: "Paratha and Yogurt",
        lunch: "Chicken Qorma",
        dinner: "Daal and Roti"
    },

    {
        day: "Friday",
        breakfast: "Eggs and Paratha",
        lunch: "Pulao",
        dinner: "Chicken Handi"
    },

    {
        day: "Saturday",
        breakfast: "French Toast",
        lunch: "Beef Pulao",
        dinner: "Chicken Tikka"
    }

];

messMenuButton.addEventListener("click", function() {

    const today = new Date().getDay();
    const todayMenu = weeklyMenu[today];

    messMenuDisplay.innerHTML = `
        <div style="
            background:#f8f6f1;
            padding:25px;
            border-radius:10px;
            border:1px solid #d6b46a;
            max-width:550px;
            margin:0 auto;
            text-align:left;
        ">

            <h3 style="color:#14243a;">
                ${todayMenu.day}'s Menu
            </h3>

            <p><strong>Breakfast:</strong> ${todayMenu.breakfast}</p>
            <p><strong>Lunch:</strong> ${todayMenu.lunch}</p>
            <p><strong>Dinner:</strong> ${todayMenu.dinner}</p>

        </div>
    `;

});


// ==============================================
// 4. FEE CALCULATOR
// ==============================================

const tuitionFees = {
    "5": 15000,
    "6": 16000,
    "7": 17000,
    "8": 18000,
    "9": 19000,
    "10": 20000
};

const hostelFees = {
    "Cedar Hostel": 8000,
    "Pine Hostel": 9000,
    "Maple Hostel": 10000
};

const messFee = 5000;

const calculateFeeButton = document.getElementById(
    "calculateFeeButton"
);

const feeResult = document.getElementById("feeResult");

let calculatedTotal = null;

function calculateTotalFee() {

    const selectedClass = document.getElementById("class").value;

    const selectedHostel = document.querySelector(
        'input[name="hostel"]:checked'
    );

    if (!selectedClass || !selectedHostel) {

        alert("Please select your class and hostel first.");

        return null;
    }

    const tuition = tuitionFees[selectedClass];

    const hostel = hostelFees[selectedHostel.value];

    const total = tuition + hostel + messFee;

    calculatedTotal = total;

    feeResult.innerHTML = `
        <div style="
            background:#f8f6f1;
            padding:25px;
            border:1px solid #d6b46a;
            border-radius:10px;
            max-width:550px;
            margin:0 auto;
            text-align:left;
        ">

            <h3 style="color:#14243a;">Estimated Fee Details</h3>

            <p>Class Tuition Fee: Rs. ${tuition.toLocaleString("en-PK")}</p>

            <p>Hostel Fee: Rs. ${hostel.toLocaleString("en-PK")}</p>

            <p>Monthly Mess Fee: Rs. ${messFee.toLocaleString("en-PK")}</p>

            <hr>

            <h3 style="color:#96743a;">
                Total: Rs. ${total.toLocaleString("en-PK")}
            </h3>

        </div>
    `;

    return total;
}

calculateFeeButton.addEventListener("click", function() {

    calculateTotalFee();

});


// ==============================================
// 5. ADMISSION FORM SUBMISSION
// ==============================================

// PHP now handles admission submission.
// JavaScript keeps browser-side validation.
// No LocalStorage admission saving is performed.

const admissionForm = document.getElementById("admissionForm");

admissionForm.addEventListener("submit", function(event) {

    if (!admissionForm.checkValidity()) {

        event.preventDefault();

        admissionForm.reportValidity();

        return;

    }

    const rollNo = document.getElementById("rollNo").value.trim();

    const rollPattern = /^OAK-[0-9]{4}-[0-9]{3}$/;

    if (!rollPattern.test(rollNo)) {

        event.preventDefault();

        alert("Invalid Roll Number. Use OAK-2023-001 format.");

        return;

    }

    const selectedHostel = document.querySelector(
        'input[name="hostel"]:checked'
    );

    if (!selectedHostel) {

        event.preventDefault();

        alert("Please select a hostel.");

        return;

    }

    // Allow the browser to submit the form to admission.php.

});
