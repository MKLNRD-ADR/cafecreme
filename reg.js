const inputs = document.querySelectorAll(".form__input");

        function addfocus() {
            let parent = this.parentNode;
            parent.classList.add("focus");
        }

        function remfocus() {
            let parent = this.parentNode;
            if (this.value.trim() === "") {
                parent.classList.remove("focus");
            }
        }

        inputs.forEach(input => {
            input.addEventListener("focus", addfocus);
            input.addEventListener("blur", remfocus);
        });