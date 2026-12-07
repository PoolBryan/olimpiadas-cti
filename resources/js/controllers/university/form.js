import initFormHandler from "../../modules/form/FormEngine";

export default function () {
    initFormHandler({
        formSelector: "#mainForm",
        submitButtonSelector: "#btnSubmit",
        baseUrl: "/university",
    });
}
