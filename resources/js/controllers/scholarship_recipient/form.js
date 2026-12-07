import initFormHandler from "../../modules/form/FormEngine";
import initTomSelect from "../../plugins/tomselect";
import initDocumentSearch from "../../plugins/documentSearch";
import initNameSearch from "../../plugins/nameSearch";

const DEFAULT_ROWS = 2;
const ADD_ROWS_STEP = 1;

export default function initResultForm() {
    initFormHandler({
        formSelector: "#mainForm",
        submitButtonSelector: "#btnSubmit",
        baseUrl: "/scholarship_recipient",
    });

    initTomSelect();
}
