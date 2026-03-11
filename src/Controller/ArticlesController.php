<?php
// src/Controller/ArticlesController.php
declare(strict_types=1);

namespace App\Controller;

class ArticlesController extends AppController
{
    public function initialize(): void
    {
        parent::initialize();
        $this->viewBuilder()->setLayout('mylayout');
    }

    /**
     * By defining function index() in our ArticlesController, users
     * can now access the logic there by requesting
     * <www.example.com/articles/index>
     */
    public function index(): void
    {
        $articles = $this->paginate($this->Articles);
        // set passes the articles into the Template
        $this->set(compact('articles'));
    }

    /**
     * If a user requests /articles/view/first-post,
     * then the value 'first-post' is passed as $slug
     */
    public function view(?string $slug = null): void
    {
        $article = $this->Articles
            ->findBySlug($slug)
            // The 'Tags' name comes directly from the
            // association you defined in ArticlesTable.php:
            ->contain('Tags')
            ->firstOrFail();
        $this->set(compact('article'));
    }

    /**
     * Do not include void return type hint
     */
    public function add()
    {
        $article = $this->Articles->newEmptyEntity();
        // Every CakePHP request includes a request object which can be accessed
        // using $this->request
        // Cake\Http\ServerRequest::is()
        if ($this->request->is('post')) {

            // pr() or debug()
//            debug($this->request->getData());
//            die();

            // Post data available in $this->request->getData
            // 1. bring the POST data into an Article Entity
            // 2. persist it using the ArticlesTable
            $article = $this->Articles->patchEntity($article, $this->request->getData());

            $article->user_id = 1;

            if ($this->Articles->save($article)) {
                $this->Flash->success(__('The article has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The article could not be saved. Please, try again.'));
        }
        // Get a list of tags
        $tags = $this->Articles->Tags->find('list')->all();

        $this->set('tags', $tags);

        $this->set('article', $article);
    }

    public function edit(?string $slug)
    {
        $article = $this->Articles
            ->findBySlug($slug)
            ->contain('Tags')
            ->firstOrFail();

        if ($this->request->is(['post', 'put']))
        {
            $this->Articles->patchEntity($article, $this->request->getData());
            if ($this->Articles->save($article))
            {
                $this->Flash->success(__('The article has been updated.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The article could not be updated. Please, try again.'));
        }
        // Get a list of tags
        $tags = $this->Articles->Tags->find('list')->all();

        $this->set('tags', $tags);

        $this->set('article', $article);
    }

    public function delete(?string $slug)
    {
        $this->request->allowMethod(['post', 'delete']);

        $article = $this->Articles->findBySlug($slug)->firstOrFail();
        if ($this->Articles->delete($article)) {
            $this->Flash->success(__('The {0} article has been deleted.', $article->title));

            return $this->redirect(['action' => 'index']);
        }
    }

    public function tags(...$tags)
    {
        $tags = $this->request->getParam('pass');

        $articles = $this->Articles->find('tagged', tags: $tags)
            ->all();

        $this->set([
            'articles' => $articles,
            'tags' => $tags,
        ]);
    }
}
