"use strict";

const byId = (id) => document.getElementById(id);
const spec = JSON.parse(byId("spec").textContent);
const titles = JSON.parse(byId("titles").textContent);
const zh = document.documentElement.lang === "zh-CN";
const label = (cn, en) => zh ? cn : en;
const base = new URL("./api/", document.baseURI);
const schemas = spec.components.schemas;
const endpoints = Object.entries(spec.paths).flatMap(([path, methods]) =>
    Object.entries(methods).map(([method, item]) => ({
        ...item, path, method, id: item.operationId,
        title: zh ? titles.operations[item.operationId] : item.summary,
        description: zh ? titles.descriptions[item.operationId] : item.description,
        group: item.tags[0],
    })),
);
const schemaList = Object.keys(schemas).map((key) => ({ id: "schema-" + key, title: key }));
const current = byId("current");
const query = byId("query");
const scope = byId("scope");
const links = byId("links");

function el(type, text, cls) {
    const node = document.createElement(type);
    if (text) node.textContent = text;
    if (cls) node.className = cls;
    return node;
}

function verb(method) {
    return el("span", method.toUpperCase(), "verb " + method);
}

function navigation() {
    const needle = query.value.trim().toLowerCase();
    const list = scope.value === "schemas" ? schemaList : endpoints.filter((op) => !scope.value || op.group === scope.value);
    links.replaceChildren();
    for (const row of list) {
        if (![row.id, row.path, row.title, row.summary, row.method].some((value) => value?.toLowerCase().includes(needle))) continue;
        const a = el("a");
        a.href = "#" + row.id;
        if (row.method) a.append(verb(row.method));
        a.append(row.title);
        if (row.path) a.append(el("small", row.path));
        links.append(a);
    }
    if (!links.childElementCount) links.append(el("p", label("未找到匹配项。", "No matches.")));
    markCurrent();
}

function markCurrent() {
    for (const item of links.children) {
        if (item.hash === location.hash) item.setAttribute("aria-current", "page");
        else item.removeAttribute("aria-current");
    }
}

function displayJSON(parent, data) {
    const text = JSON.stringify(data, null, 2);
    const refs = new Set(Array.from(text.matchAll(/#\/components\/schemas\/([A-Za-z0-9_.-]+)/g), (m) => m[1]));
    if (refs.size) {
        const row = el("div", label("相关模型", "Related schemas"), "links");
        for (const key of refs) {
            const link = el("a", key);
            link.href = "#schema-" + key;
            row.append(link);
        }
        parent.append(row);
    }
    parent.append(el("pre", text));
}

function fold(parent, title, data) {
    const details = el("details");
    details.append(el("summary", title));
    displayJSON(details, data);
    parent.append(details);
}

function resolve(schema) {
    return schema?.$ref ? schemas[schema.$ref.split("/").at(-1)] : schema;
}

function exampleFor(schema, depth = 0) {
    schema = resolve(schema);
    if (!schema || depth > 4) return null;
    // Do not prefill credentials or issue requests using invented user data.
    if (schema.enum) return schema.enum[0];
    if (schema.properties) {
        return Object.fromEntries((schema.required ?? []).map((key) => [key, exampleFor(schema.properties[key], depth + 1)]));
    }
    if (schema.oneOf) return exampleFor(schema.oneOf[0], depth + 1);
    if (schema.type === "array") return [exampleFor(schema.items, depth + 1)];
    if (schema.type === "boolean") return false;
    if (["integer", "number"].includes(schema.type)) return schema.minimum ?? 0;
    return "";
}

function parameters(form, op) {
    const inputs = [];
    function field(name, location, param, required, info) {
        const container = el("label", name + (required ? " *" : ""));
        const type = param.type ?? "string";
        const place = location === "path" ? "路径" : "查询";
        const description = zh ? place + " · " + titles.fields[name] : [location, type, info].filter(Boolean).join(" · ");
        const input = el("input");
        input.required = Boolean(required);
        input.autocomplete = "off";
        if (type === "integer" || type === "number") {
            input.type = "number";
            input.step = type === "integer" ? "1" : "any";
        }
        input.placeholder = param.enum ? param.enum.join(" / ") : String(param.example ?? "");
        container.append(el("small", description), input);
        form.append(container);
        inputs.push({ location, name, input });
    }
    const args = (op.parameters ?? []).filter((param) => param.in !== "header");
    for (const arg of args) {
        if (arg.schema.properties) {
            for (const [key, param] of Object.entries(arg.schema.properties)) {
                field(arg.name + "[" + key + "]", arg.in, param, false, param.description);
            }
        } else {
            field(arg.name, arg.in, arg.schema, arg.required, arg.description);
        }
    }
    return inputs;
}

function requestBody(form, op) {
    if (!op.requestBody) return () => undefined;
    const formats = op.requestBody.content;
    fold(form, label("请求体结构", "Request schema"), formats);
    if (formats["multipart/form-data"]) {
        const file = el("input");
        file.type = "file";
        file.multiple = op.id !== "importIngredients";
        file.required = true;
        const wrapper = el("label", label("选择文件", "Choose file"));
        wrapper.append(file);
        form.append(wrapper);
        return () => {
            const data = new FormData();
            Array.from(file.files).forEach((item, i) => {
                if (op.id === "uploadImage") {
                    data.append("images[" + i + "][image]", item);
                    data.append("images[" + i + "][sort]", String(i + 1));
                } else data.append(file.multiple ? "images[]" : "source", item);
            });
            return data;
        };
    }
    const area = el("textarea");
    area.spellcheck = false;
    area.autocomplete = "off";
    area.value = JSON.stringify(exampleFor(formats["application/json"]?.schema), null, 2);
    const wrapper = el("label", label("请求正文（JSON）", "Request body (JSON)"));
    wrapper.append(area);
    form.append(wrapper);
    return (headers) => {
        headers.set("Content-Type", "application/json");
        return JSON.stringify(JSON.parse(area.value));
    };
}

function consoleFor(op) {
    const form = el("form");
    form.autocomplete = "off";
    const fields = el("div", null, "fields");
    const inputs = parameters(fields, op);
    if (inputs.length) {
        form.append(el("h3", label("请求参数", "Parameters")), fields);
    }
    const body = requestBody(form, op);
    const writable = op.method !== "get";
    if (writable) {
        const check = el("input");
        check.type = "checkbox";
        check.required = true;
        const warning = el("label", "", "warning");
        warning.append(check, " " + label("我确认向本地服务发送此请求，操作可能修改实际数据。", "I understand this request may change the local data."));
        form.append(warning);
    }
    const submit = el("button", label("发送 ", "Send ") + op.method.toUpperCase(), "primary");
    submit.type = "submit";
    const output = el("div");
    output.setAttribute("aria-live", "polite");
    form.append(submit, output);
    form.addEventListener("submit", async (event) => {
        event.preventDefault();
        submit.disabled = true;
        output.textContent = label("正在请求…", "Sending…");
        try {
            const query = new URLSearchParams();
            let path = op.path;
            for (const {input, name, location} of inputs) {
                const value = input.value.trim();
                if (location === "path") {
                    if (!value || value === "." || value === ".." || /[/\\]/.test(value)) {
                        throw new Error(label("请填写有效的路径参数。", "Enter a valid path parameter."));
                    }
                    path = path.replace("{" + name + "}", encodeURIComponent(value));
                } else if (value) query.set(name, value);
            }
            const url = new URL(path.slice(1), base);
            url.search = query;
            const headers = new Headers({Accept:"application/json", "Accept-Language":document.documentElement.lang});
            if (byId("token").value) headers.set("Authorization", "Bearer " + byId("token").value.trim());
            if (byId("bar").value) headers.set("Bar-Assistant-Bar-Id", byId("bar").value);
            const response = await fetch(url, {
                method:op.method.toUpperCase(), headers, body:body(headers), redirect:"error",
                cache:"no-store", credentials:"omit", mode:"same-origin",
            });
            output.replaceChildren(el("h3", "HTTP " + response.status + " · " + response.statusText));
            fold(output, label("响应头", "Response headers"), Object.fromEntries(response.headers));
            const type = response.headers.get("Content-Type") ?? "";
            if (response.status === 204) return;
            if (type.includes("json")) {
                output.append(el("pre", JSON.stringify(await response.json(), null, 2)));
            } else if (type.startsWith("text/")) {
                output.append(el("pre", await response.text()));
            } else {
                const file = await response.blob();
                const button = el("button", label("下载响应文件", "Download response"));
                button.type = "button";
                button.onclick = () => {
                    const a = el("a");
                    a.download = op.id;
                    a.href = URL.createObjectURL(file);
                    a.click();
                    window.setTimeout(() => URL.revokeObjectURL(a.href), 1000);
                };
                output.append(button);
            }
        } catch (error) {
            output.textContent = error instanceof SyntaxError
                ? label("JSON 格式有误，请检查请求和响应。", "Check the JSON format.")
                : label("请求未完成，请检查参数和本地服务。重定向已禁用。", "Check the request and local service. Redirects are disabled.");
        } finally {
            submit.disabled = false;
        }
    });
    current.append(form);
}

function display() {
    const id = location.hash.slice(1) || "showServerVersion";
    const op = endpoints.find((row) => row.id === id);
    current.replaceChildren();
    byId("language").hash = location.hash;
    if (op) {
        const secured = (op.security ?? spec.security).some((rule) => rule.user_token);
        const context = (op.parameters ?? []).some((arg) => arg.in === "header");
        const path = el("div", null, "endpoint");
        path.append(verb(op.method), el("code", base.pathname.slice(0, -1) + op.path));
        current.append(el("h2", op.title), path);
        const labels = [secured ? label("需登录", "Bearer token") : label("公开访问", "Public")];
        if (context) labels.push(label("需指定酒吧编号", "Bar ID required"));
        current.append(el("p", labels.join(" · ")));
        if (op.description) current.append(el("p", op.description, "description"));
        fold(current, label("接口定义", "Operation"), spec.paths[op.path][op.method]);
        consoleFor(op);
        current.append(el("h3", label("响应说明", "Responses")));
        for (const [status, response] of Object.entries(op.responses)) {
            fold(current, status + " · " + response.description, response);
        }
    } else if (id.startsWith("schema-") && Object.hasOwn(schemas, id.slice(7))) {
        const key = id.slice(7);
        current.append(el("h2", key));
        displayJSON(current, schemas[key]);
    } else current.append(el("p", label("未找到该接口或模型。", "No such operation or schema.")));
    markCurrent();
}

for (const group of new Set(endpoints.map((row) => row.group))) {
    scope.add(new Option(zh ? titles.tags[group] : group, group));
}
query.addEventListener("input", navigation);
scope.addEventListener("change", navigation);
byId("clear").addEventListener("click", () => {
    byId("token").value = "";
    byId("bar").value = "";
});
window.addEventListener("hashchange", () => {
    display();
    current.focus();
    current.scrollIntoView();
});
navigation();
display();
