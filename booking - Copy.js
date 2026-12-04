const bookingForm = document.querySelector("#booking-form");

if (bookingForm) {
  const submitButton = bookingForm.querySelector('button[type="submit"]');
  const responseMessage = document.querySelector("#booking-response");
  const idleButtonLabel = submitButton.dataset.idleLabel || "Send booking enquiry";

  bookingForm.addEventListener("submit", async (event) => {
    event.preventDefault();
    responseMessage.textContent = "";
    submitButton.disabled = true;
    submitButton.textContent = "Sending…";

    try {
      const response = await fetch(bookingForm.action, {
        method: "POST",
        body: new FormData(bookingForm),
        headers: { Accept: "application/json" },
      });
      let result;
      try {
        result = await response.json();
      } catch {
        throw new Error("The booking service returned an unreadable response.");
      }

      if (!response.ok || !result.ok) {
        throw new Error(result.message || "We could not save your enquiry.");
      }

      responseMessage.textContent =
        `${result.message} Your reference is ${result.reference}.`;
      responseMessage.classList.add("is-success");
      bookingForm.reset();
    } catch (error) {
      responseMessage.textContent =
        error instanceof Error
          ? error.message
          : "We could not save your enquiry. Please try again.";
      responseMessage.classList.remove("is-success");
    } finally {
      submitButton.disabled = false;
      submitButton.textContent = `${idleButtonLabel} →`;
    }
  });
}
