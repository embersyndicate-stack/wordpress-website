
document.addEventListener('DOMContentLoaded', function() {
    function el(tag, attrs, text) {
        var e = document.createElement(tag);
        if (attrs) Object.keys(attrs).forEach(function(k){ e.setAttribute(k, attrs[k]); });
        if (text) e.textContent = text;
        return e;
    }

    function renderJobs(root, jobs) {
        root.innerHTML = '';
        if (!jobs || jobs.length === 0) {
            root.appendChild(el('div', { 'class': 'dpro-no-jobs' }, 'No jobs available.'));
            return;
        }
        var list = el('div', { 'class': 'dpro-jobs-list' });
        jobs.forEach(function(job){
            var card = el('div', { 'class': 'dpro-job-card' });
            var title = el('h3', null, job.title.rendered || job.title || 'Untitled');
            var excerpt = el('div', { 'class': 'dpro-job-excerpt' }, job.excerpt && job.excerpt.rendered ? (new DOMParser()).parseFromString(job.excerpt.rendered, 'text/html').body.textContent : '');
            var link = el('a', { 'href': job.link || '#', 'class': 'dpro-job-link' }, 'View');
            card.appendChild(title);
            card.appendChild(excerpt);
            card.appendChild(link);
            list.appendChild(card);
        });
        root.appendChild(list);
    }

    function fetchJobs(root) {
        var restUrl = (typeof DproJobsData !== 'undefined' && DproJobsData.restUrl) ? DproJobsData.restUrl : '/';
        var nonce = (typeof DproJobsData !== 'undefined' && DproJobsData.nonce) ? DproJobsData.nonce : '';
        var endpoint = restUrl.replace(/\/$/,'') + '/job-portal/v1/jobs';
        fetch(endpoint, {
            credentials: 'include',
            headers: {
                'X-WP-Nonce': nonce,
                'Accept': 'application/json'
            }
        }).then(function(resp){
            if (!resp.ok) throw new Error('Network response was not ok');
            return resp.json();
        }).then(function(data){
            renderJobs(root, Array.isArray(data) ? data : (data.jobs || []));
        }).catch(function(err){
            root.innerHTML = '<div class="dpro-error">Error loading jobs.</div>';
            console.error(err);
        });
    }

    var roots = document.querySelectorAll('.dpro-jobs-root');
    roots.forEach(function(root){
        fetchJobs(root);
    });
});
