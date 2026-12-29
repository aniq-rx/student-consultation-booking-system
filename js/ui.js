/**
 * Minimal UI-Only Script (js/ui.js)
 * Handles visual interactions only. All data/business logic lives in PHP.
 */
document.addEventListener("DOMContentLoaded", () => {
  // 1. Mobile Sidebar Toggle
  const menuToggle = document.getElementById("menuToggle");
  const sidebar = document.getElementById("sidebar");
  if (menuToggle && sidebar) {
    const closeSidebar = () => {
      sidebar.classList.remove("open");
      menuToggle.setAttribute("aria-expanded", "false");
    };

    menuToggle.addEventListener("click", () => {
      const isOpen = sidebar.classList.toggle("open");
      menuToggle.setAttribute("aria-expanded", String(isOpen));
    });

    document.addEventListener("click", (event) => {
      if (
        sidebar.classList.contains("open") &&
        !sidebar.contains(event.target) &&
        !menuToggle.contains(event.target)
      ) {
        closeSidebar();
      }
    });

    document.addEventListener("keydown", (event) => {
      if (event.key === "Escape") closeSidebar();
    });

    sidebar.querySelectorAll("a").forEach((link) => {
      link.addEventListener("click", closeSidebar);
    });
  }

  // 2. Notification Dropdown
  const notifBtn = document.getElementById("notifBtn");
  const notifDropdown = document.getElementById("notifDropdown");
  if (notifBtn && notifDropdown) {
    notifBtn.addEventListener("click", () => {
      const isHidden = notifDropdown.classList.toggle("hidden");
      notifBtn.setAttribute("aria-expanded", String(!isHidden));
    });
  }

  // 3. Login Quick-Fill Dummy Buttons
  document.querySelectorAll("[data-fill-login]").forEach((btn) => {
    btn.addEventListener("click", () => {
      const idInput = document.getElementById("user_id_input");
      const passInput = document.getElementById("password");
      if (idInput) idInput.value = btn.dataset.id;
      if (passInput) passInput.value = btn.dataset.pass;
    });
  });

  // 4. Copy Meeting Link
  document.querySelectorAll("[data-copy-link]").forEach((btn) => {
    btn.addEventListener("click", () => {
      if (navigator.clipboard) navigator.clipboard.writeText(btn.dataset.copyLink);
      const container = document.getElementById("toastContainer");
      if (container) {
        const toast = document.createElement("div");
        toast.className = "toast success";
        toast.textContent = "Meeting link copied to clipboard.";
        container.appendChild(toast);
        setTimeout(() => toast.remove(), 3000);
      }
    });
  });

  // 5. Student: Open Booking Modal
  const bookingModal = document.getElementById("bookingModal");
  if (bookingModal) {
    document.querySelectorAll("[data-open-booking]").forEach((btn) => {
      btn.addEventListener("click", () => {
        document.getElementById("modalSlotId").value = btn.dataset.slotId;
        document.getElementById("course_code").value = btn.dataset.course;
        const locationPart =
          btn.dataset.type === "Online" || !btn.dataset.location
            ? ""
            : ` (${btn.dataset.location})`;
        document.getElementById("bookingSlotSummary").innerHTML = `
          <strong>${btn.dataset.lecturer}</strong><br />  
          Course: <strong>${btn.dataset.course} | ${btn.dataset.courseN} </strong><br />
          Date: <strong>${btn.dataset.slotDate}</strong><br />
          Time: <strong>${btn.dataset.slotTime}</strong><br />
          Type: <strong>${btn.dataset.type}</strong>${locationPart}
        `;
        bookingModal.classList.remove("hidden");
      });
    });
  }

  // 6. Student: Open Cancel Modal
  const cancelModal = document.getElementById("cancelModal");
  if (cancelModal) {
    document.querySelectorAll("[data-open-cancel]").forEach((btn) => {
      btn.addEventListener("click", () => {
        document.getElementById("cancelRequestId").value = btn.dataset.requestId;
        document.getElementById("cancelModalMessage").textContent =
          `Are you sure you want to cancel your consultation on ${btn.dataset.summary}?`;
        cancelModal.classList.remove("hidden");
      });
    });
  }

  // 7. Lecturer: Toggle Location (Face-to-Face) vs Meeting Link (Online)
  const typeSelect = document.querySelector("[data-toggle-type]");
  const locationGroup = document.getElementById("locationGroup");
  const locationInput = document.getElementById("location");
  const linkGroup = document.getElementById("meetingLinkGroup");
  const linkInput = document.getElementById("meeting_link");

  if (typeSelect && locationGroup && linkGroup) {
    const syncFields = () => {
      const isOnline = typeSelect.value === "Online";

      // Face-to-Face: show location, hide & disable meeting link
      locationGroup.classList.toggle("hidden", isOnline);
      if (locationInput) {
        locationInput.disabled = isOnline;
        locationInput.required = !isOnline;
        if (isOnline) locationInput.value = "";
      }

      // Online: show meeting link, hide & disable location
      linkGroup.classList.toggle("hidden", !isOnline);
      if (linkInput) {
        linkInput.value = "https://meet.google.com/ujn-xgbs-qfy";
        linkInput.disabled = !isOnline;
        linkInput.required = isOnline;
        if (!isOnline) linkInput.value = "";
      }
    };

    typeSelect.addEventListener("change", syncFields);
    syncFields();
  }

  // 8. Lecturer: Open Reject Modal
  const rejectModal = document.getElementById("rejectModal");
  if (rejectModal) {
    document.querySelectorAll("[data-open-reject]").forEach((btn) => {
      btn.addEventListener("click", () => {
        document.getElementById("rejectRequestId").value = btn.dataset.requestId;
        document.getElementById("rejectModalStudent").textContent =
          `Provide a reason for rejecting ${btn.dataset.student}'s consultation request.`;
        rejectModal.classList.remove("hidden");
      });
    });
  }

  // 8. Lecturer: Open Approve Modal
  const approveModal = document.getElementById("approveModal");
  if (approveModal) {
    document.querySelectorAll("[data-open-approve]").forEach((btn) => {
      btn.addEventListener("click", () => {
        document.getElementById("approveRequestId").value = btn.dataset.requestId;
        document.getElementById("approveModalStudent").textContent =
          `Provide a reason for approving ${btn.dataset.student}'s consultation request.`;
        approveModal.classList.remove("hidden");
      });
    });
  }

  // 9. Close Any Modal
  document.querySelectorAll("[data-close-modal]").forEach((btn) => {
    btn.addEventListener("click", () => {
      const target = document.getElementById(btn.dataset.closeModal);
      if (target) target.classList.add("hidden");
    });
  });

  // 10. Visibility Toggle for Password Fields
  const eyeSVG = `<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>`;
  const eyeOffSVG = `<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>`;

  document.querySelectorAll("[data-toggle-password]").forEach((btn) => {
    btn.addEventListener("click", () => {
      const input = document.getElementById(btn.dataset.togglePassword);
      if (!input) return;

      const isVisible = input.type === "password";
      input.type = isVisible ? "text" : "password";
      btn.innerHTML = isVisible ? eyeOffSVG : eyeSVG;
      btn.setAttribute("aria-label", isVisible ? "Hide password" : "Show password");
      btn.setAttribute("aria-pressed", String(isVisible));
    });
  });

  const dateInput = document.getElementById("slot_date");

  if (dateInput) {
    const today = new Date();
    const year = today.getFullYear();
    const month = String(today.getMonth() + 1).padStart(2, "0");
    const day = String(today.getDate()).padStart(2, "0");

    const minDate = `${year}-${month}-${day}`;
    dateInput.setAttribute("min", minDate);

    // Block manual typing of past dates
    dateInput.addEventListener("change", () => {
      if (dateInput.value && dateInput.value < minDate) {
        alert("Please select today or a future date.");
        dateInput.value = ""; // Clears the invalid date (or set to minDate)
      }
    });
  }

  // document.getElementById('bookBtn').addEventListener('click', function() {

  //   this.disabled = true;
  //   this.innerText = 'Processing...';

  // });

  // 11. Lecturer: Open Slot Details Modal
  const slotDetailsModal = document.getElementById("slotDetailsModal");
  if (slotDetailsModal) {
    document.querySelectorAll("[data-open-slot-details]").forEach((btn) => {
      btn.addEventListener("click", () => {
        document.getElementById("detailCourse").textContent =
          `${btn.dataset.courseCode} — ${btn.dataset.courseName}`;
        document.getElementById("detailDate").textContent = btn.dataset.date;
        document.getElementById("detailTime").textContent = btn.dataset.time;
        document.getElementById("detailType").textContent = btn.dataset.type;
        document.getElementById("detailLocation").textContent = btn.dataset.location ?? "";
        document.getElementById("detailAvailability").textContent = btn.dataset.availability;
        document.getElementById("detailStatus").textContent = btn.dataset.status;

        const linkWrap = document.getElementById("detailLinkWrap");
        const linkEl = document.getElementById("detailLink");
        if (btn.dataset.type === "Online" && btn.dataset.meetingLink) {
          linkEl.href = btn.dataset.meetingLink;
          linkWrap.classList.remove("hidden");
        } else {
          linkWrap.classList.add("hidden");
        }

        slotDetailsModal.classList.remove("hidden");
      });
    });
  }

  // 12. Lecturer: Open Delete Slot Modal
  const deleteSlotModal = document.getElementById("deleteSlotModal");
  if (deleteSlotModal) {
    document.querySelectorAll("[data-open-delete-slot]").forEach((btn) => {
      btn.addEventListener("click", () => {
        document.getElementById("deleteSlotId").value = btn.dataset.slotId;
        document.getElementById("deleteSlotMessage").textContent =
          `Are you sure you want to delete the slot for ${btn.dataset.summary}? This action cannot be undone.`;
        deleteSlotModal.classList.remove("hidden");
      });
    });
  }

  // 13. Lecturer: Open Edit Slot Modal
  const editSlotModal = document.getElementById("editSlotModal");
  if (editSlotModal) {
    const editType = document.getElementById("editConsultationType");
    const editLinkGroup = document.getElementById("editMeetingLinkGroup");
    const editLinkInput = document.getElementById("editMeetingLink");
    const editLocationInput = document.getElementById("editLocation");
    const editLocationGroup =
      document.getElementById("editLocationGroup") ||
      editLocationInput?.closest(".form-group");

    const syncEditFields = () => {
      const isOnline = editType.value === "Online";

      if (editLocationGroup) {
        editLocationGroup.classList.toggle("hidden", isOnline);
      }
      if (editLocationInput) {
        editLocationInput.disabled = isOnline;
        editLocationInput.required = !isOnline;
        if (isOnline) editLocationInput.value = "";
      }

      if (editLinkGroup) {
        editLinkGroup.classList.toggle("hidden", !isOnline);
      }
      if (editLinkInput) {
        editLinkInput.disabled = !isOnline;
        editLinkInput.required = isOnline;
        if (!isOnline) editLinkInput.value = "";
      }
    };

    editType.addEventListener("change", syncEditFields);

    document.querySelectorAll("[data-open-edit-slot]").forEach((btn) => {
      btn.addEventListener("click", () => {
        document.getElementById("editSlotId").value = btn.dataset.slotId;
        document.getElementById("editCourseCode").value = btn.dataset.courseId;
        document.getElementById("editSlotDate").value = btn.dataset.date;
        document.getElementById("editStartTime").value = btn.dataset.startTime;
        document.getElementById("editEndTime").value = btn.dataset.endTime;
        editType.value = btn.dataset.type;
        editLocationInput.value = btn.dataset.location ?? "";
        editLinkInput.value = btn.dataset.meetingLink ?? "";

        syncEditFields();
        editSlotModal.classList.remove("hidden");
      });
    });
  }
});